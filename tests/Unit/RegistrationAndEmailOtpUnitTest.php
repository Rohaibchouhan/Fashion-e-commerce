<?php

namespace Tests\Unit;

require_once __DIR__ . '/../TestCase.php';

use App\Enums\UserRole;
use App\Http\Controllers\Api\V1\Auth\AuthController;
use App\Http\Requests\Auth\CustomerRegisterRequest;
use App\Mail\EmailActivationOtpMail;
use App\Models\EmailLog;
use App\Models\EmailVerificationOtp;
use App\Models\Role;
use App\Models\User;
use App\Services\AuthService;
use App\Services\EmailOtpService;
use Illuminate\Auth\Events\Registered;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;
use Mockery;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use RuntimeException;
use Tests\TestCase;

class RegistrationAndEmailOtpUnitTest extends TestCase
{
    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    public function test_customer_register_request_normalizes_whitespace_and_case_before_validation(): void
    {
        $request = CustomerRegisterRequest::create('/api/v1/auth/register', 'POST', [
            'name' => 'Alex Morgan',
            'email' => '  Alex.Morgan@EXAMPLE.COM  ',
            'password' => 'SecretPass123!',
        ]);

        $ref = new \ReflectionMethod($request, 'prepareForValidation');
        $ref->setAccessible(true);
        $ref->invoke($request);

        $this->assertSame('alex.morgan@example.com', $request->input('email'));
    }

    public function test_user_model_does_not_implement_must_verify_email_preventing_duplicate_default_mail(): void
    {
        $this->assertFalse(is_subclass_of(User::class, MustVerifyEmail::class));
    }

    #[RunInSeparateProcess]
    public function test_pending_activation_login_returns_otp_message_without_issuing_token(): void
    {
        $userAlias = Mockery::mock('alias:' . User::class);
        $pendingUser = clone $userAlias;
        $pendingUser->id = 42;
        $pendingUser->email = 'pending@example.com';
        $pendingUser->password = Hash::make('Password123!');
        $pendingUser->status = 'pending_activation';
        $pendingUser->shouldReceive('isCustomer')->once()->andReturn(true);
        $pendingUser->shouldReceive('isAdminStaff')->once()->andReturn(false);

        $q = Mockery::mock();
        $q->shouldReceive('first')->once()->andReturn($pendingUser);
        $userAlias->shouldReceive('where')->with('email', 'pending@example.com')->once()->andReturn($q);
        $pendingUser->shouldNotReceive('createToken');

        $service = new AuthService(Mockery::mock(EmailOtpService::class));

        try {
            $service->loginCustomer('Pending@Example.COM', 'Password123!');
            $this->fail('Expected ValidationException for pending_activation user.');
        } catch (ValidationException $e) {
            $msg = $e->errors()['email'][0] ?? '';
            $this->assertStringContainsString('6-digit verification code', $msg);
            $this->assertStringNotContainsString('verification link', $msg);
        }
    }

    #[RunInSeparateProcess]
    public function test_register_customer_succeeds_atomically_and_queues_only_custom_otp_mail(): void
    {
        Mail::fake();
        Notification::fake();
        Event::fake([Registered::class]);
        DB::shouldReceive('transaction')->twice()->andReturnUsing(fn ($cb) => $cb());

        $userAlias = Mockery::mock('alias:' . User::class);
        $createdUser = clone $userAlias;
        $createdUser->id = 101;
        $createdUser->name = 'New Shopper';
        $createdUser->email = 'new.shopper@example.com';
        $createdUser->status = 'pending_activation';
        $createdUser->shouldReceive('roles')->once()->andReturn(
            Mockery::mock()->shouldReceive('syncWithoutDetaching')->with([5])->once()->getMock()
        );
        $createdUser->shouldReceive('customerProfile')->once()->andReturn(
            Mockery::mock()->shouldReceive('create')->once()->andReturnTrue()->getMock()
        );
        $createdUser->shouldReceive('getKey')->andReturn(101);
        $createdUser->shouldReceive('load')->with('customerProfile', 'addresses', 'roles')->once()->andReturnSelf();
        $userLockQ = Mockery::mock();
        $userLockQ->shouldReceive('lockForUpdate')->once()->andReturnSelf();
        $userLockQ->shouldReceive('first')->once()->andReturn($createdUser);
        $userAlias->shouldReceive('where')->with('id', 101)->once()->andReturn($userLockQ);
        $userAlias->shouldReceive('create')->once()->with(Mockery::on(function (array $data): bool {
            return ($data['email'] ?? null) === 'new.shopper@example.com'
                && ($data['status'] ?? null) === 'pending_activation';
        }))->andReturn($createdUser);

        $roleAlias = Mockery::mock('alias:' . Role::class);
        $roleObj = clone $roleAlias;
        $roleObj->id = 5;
        $roleQ = Mockery::mock();
        $roleQ->shouldReceive('first')->once()->andReturn($roleObj);
        $roleAlias->shouldReceive('where')->with('slug', UserRole::CUSTOMER->value)->once()->andReturn($roleQ);

        $otpAlias = Mockery::mock('alias:' . EmailVerificationOtp::class);
        $invQ = Mockery::mock();
        $invQ->shouldReceive('where')->with('purpose', EmailOtpService::PURPOSE_ACCOUNT_ACTIVATION)->once()->andReturnSelf();
        $invQ->shouldReceive('whereNull')->with('consumed_at')->once()->andReturnSelf();
        $invQ->shouldReceive('whereNull')->with('invalidated_at')->once()->andReturnSelf();
        $invQ->shouldReceive('update')->once()->andReturn(0);
        $otpAlias->shouldReceive('where')->with('user_id', 101)->once()->andReturn($invQ);
        $otpRecord = clone $otpAlias;
        $otpRecord->id = 77;
        $otpAlias->shouldReceive('create')->once()->andReturn($otpRecord);

        $emailLogAlias = Mockery::mock('alias:' . EmailLog::class);
        $emailLogAlias->shouldReceive('create')->once()->andReturnTrue();

        $service = new AuthService(new EmailOtpService());
        $result = $service->registerCustomer([
            'name' => 'New Shopper',
            'email' => '  New.Shopper@Example.COM ',
            'password' => 'Password123!',
        ]);

        $this->assertTrue($result['requires_activation']);
        $this->assertTrue($result['otp_dispatched']);
        $this->assertNull($result['token']);

        Event::assertDispatched(Registered::class, fn ($e) => $e->user === $createdUser);
        Mail::assertQueued(EmailActivationOtpMail::class, fn ($m) => $m->hasTo('new.shopper@example.com') && strlen($m->otp) === 6);
        Notification::assertNothingSentTo($createdUser, VerifyEmail::class);
    }

    #[RunInSeparateProcess]
    public function test_otp_queue_failure_during_registration_is_recoverable_without_exposing_otp(): void
    {
        $emailLogAlias = Mockery::mock('alias:' . EmailLog::class);
        $emailLogAlias->shouldReceive('create')->once()->with(Mockery::on(function (array $data): bool {
            return ($data['status'] ?? null) === 'failed'
                && ($data['error_message'] ?? null) === 'SMTP connection refused';
        }))->andReturnTrue();

        $user = new User([
            'name' => 'Recoverable User',
            'email' => 'recover@example.com',
            'status' => 'pending_activation',
        ]);
        $user->id = 55;
        $user->setRelation('customerProfile', null);
        $user->setRelation('addresses', new \Illuminate\Database\Eloquent\Collection());
        $user->setRelation('roles', new \Illuminate\Database\Eloquent\Collection());

        $otpRecord = Mockery::mock(EmailVerificationOtp::class)->makePartial();
        $otpRecord->shouldReceive('update')->once()->with(['last_sent_at' => null])->andReturnTrue();

        Mail::shouldReceive('to')->with('recover@example.com')->once()->andThrow(new RuntimeException('SMTP connection refused'));

        $otpService = new EmailOtpService();
        $dispatched = $otpService->dispatchActivationOtpEmail($user, $otpRecord, '654321', 15, false);

        $this->assertFalse($dispatched);

        // Verify AuthController::register() surfaces safe recoverable 201 response when otp_dispatched is false
        $authService = Mockery::mock(AuthService::class);
        $authService->shouldReceive('registerCustomer')->once()->andReturn([
            'user' => $user,
            'token' => null,
            'requires_activation' => true,
            'otp_dispatched' => false,
        ]);

        $req = Mockery::mock(CustomerRegisterRequest::class);
        $req->shouldReceive('validated')->once()->andReturn([
            'name' => 'Recoverable User',
            'email' => 'recover@example.com',
            'password' => 'Password123!',
        ]);

        $controller = new AuthController($authService, $otpService);
        $response = $controller->register($req);
        $payload = $response->getData(true);

        $this->assertSame(201, $response->getStatusCode());
        $this->assertTrue($payload['success']);
        $this->assertTrue($payload['data']['requires_activation']);
        $this->assertFalse($payload['data']['otp_dispatched']);
        $this->assertNull($payload['data']['token']);
        $this->assertStringContainsString('Resend', $payload['message']);
        $this->assertStringNotContainsString('654321', json_encode($payload));
    }
}
