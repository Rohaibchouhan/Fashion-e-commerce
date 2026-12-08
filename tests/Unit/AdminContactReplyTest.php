<?php

namespace Tests\Unit;

require_once __DIR__ . '/../TestCase.php';

use App\Http\Controllers\Admin\ContactController;
use App\Mail\ContactReplyMail;
use App\Models\ContactMessage;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\ValidationException;
use Mockery;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use RuntimeException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class AdminContactReplyTest extends TestCase
{
    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    public function test_contact_reply_route_is_protected_by_customers_manage_permission(): void
    {
        $route = Route::getRoutes()->getByName('admin.contacts.reply');
        $this->assertNotNull($route);
        $this->assertContains('permission:customers.manage', $route->gatherMiddleware());
    }

    public function test_unauthorized_admin_cannot_access_or_reply_to_contact_messages(): void
    {
        $user = Mockery::mock(User::class)->makePartial();
        $user->shouldReceive('hasPermission')->with('customers.view')->andReturn(false);
        $user->shouldReceive('hasPermission')->with('customers.manage')->andReturn(false);

        $controller = new ContactController();
        $contact = new ContactMessage(['ticket_number' => 'TKT-1001', 'email' => 'cust@example.com']);

        $indexReq = Request::create('/admin/contacts', 'GET');
        $indexReq->setUserResolver(fn () => $user);

        try {
            $controller->index($indexReq);
            $this->fail('Expected 403 for unauthorized index.');
        } catch (HttpException $e) {
            $this->assertSame(403, $e->getStatusCode());
        }

        $replyReq = Request::create('/admin/contacts/1/reply', 'POST', [
            'subject' => 'Re: Order',
            'reply_body' => 'Hello',
        ]);
        $replyReq->setUserResolver(fn () => $user);

        try {
            $controller->reply($replyReq, $contact);
            $this->fail('Expected 403 for unauthorized reply.');
        } catch (HttpException $e) {
            $this->assertSame(403, $e->getStatusCode());
        }
    }

    public function test_reply_rejects_empty_or_whitespace_content(): void
    {
        $actor = Mockery::mock(User::class)->makePartial();
        $actor->id = 1;
        $actor->shouldReceive('hasPermission')->with('customers.manage')->andReturn(true);

        $controller = new ContactController();
        $contact = new ContactMessage(['ticket_number' => 'TKT-1002', 'email' => 'cust@example.com']);

        $request = Request::create('/admin/contacts/1/reply', 'POST', [
            'subject' => '   ',
            'reply_body' => '   ',
        ]);
        $request->setUserResolver(fn () => $actor);

        $this->expectException(ValidationException::class);
        $controller->reply($request, $contact);
    }

    #[RunInSeparateProcess]
    public function test_authorized_admin_reply_queues_email_persists_queued_reply_and_does_not_mark_resolved(): void
    {
        Mail::fake();

        $actor = Mockery::mock(User::class)->makePartial();
        $actor->id = 5;
        $actor->name = 'Support Agent';
        $actor->shouldReceive('hasPermission')->with('customers.manage')->andReturn(true);

        $contact = Mockery::mock(ContactMessage::class)->makePartial();
        $contact->id = 10;
        $contact->ticket_number = 'TKT-2026-01';
        $contact->name = 'Jane Doe';
        $contact->email = 'jane@example.com';
        $contact->message = 'Where is my parcel?';
        $contact->status = 'unread';
        $contact->shouldReceive('update')
            ->once()
            ->with(['status' => 'read'])
            ->andReturn(true);

        $replyAlias = Mockery::mock('alias:App\Models\ContactReply');
        $idempQuery = Mockery::mock();
        $idempQuery->shouldReceive('where')->with('idempotency_key', 'uuid-123')->once()->andReturnSelf();
        $idempQuery->shouldReceive('exists')->once()->andReturn(false);
        $replyAlias->shouldReceive('where')->with('contact_message_id', 10)->once()->andReturn($idempQuery);

        $replyAlias->shouldReceive('create')
            ->once()
            ->withArgs(function (array $data) {
                return $data['contact_message_id'] === 10
                    && $data['admin_user_id'] === 5
                    && $data['recipient_email'] === 'jane@example.com'
                    && $data['delivery_status'] === 'queued'
                    && $data['idempotency_key'] === 'uuid-123';
            })
            ->andReturn((object) ['id' => 77]);

        $emailLogAlias = Mockery::mock('alias:App\Models\EmailLog');
        $emailLogAlias->shouldReceive('create')
            ->once()
            ->withArgs(fn (array $data) => $data['status'] === 'queued' && $data['template_name'] === 'emails.contact.reply')
            ->andReturn((object) ['id' => 88]);

        $activityAlias = Mockery::mock('alias:App\Models\ActivityLog');
        $activityAlias->shouldReceive('log')
            ->once()
            ->with('contact.reply_queued', Mockery::type('string'), $contact);

        DB::shouldReceive('transaction')->once()->andReturnUsing(fn (callable $cb) => $cb());

        $controller = new ContactController();
        $request = Request::create('/admin/contacts/10/reply', 'POST', [
            'subject' => 'Shipping Update',
            'reply_body' => 'Your package is out for delivery today.',
            'idempotency_key' => 'uuid-123',
        ]);
        $request->setUserResolver(fn () => $actor);

        $response = $controller->reply($request, $contact);

        $this->assertSame(302, $response->getStatusCode());
        $this->assertStringContainsString('Reply queued', (string) session('success'));

        Mail::assertQueued(ContactReplyMail::class, function (ContactReplyMail $mail) {
            return $mail->hasTo('jane@example.com')
                && $mail->ticketNumber === 'TKT-2026-01'
                && $mail->replySubject === 'Shipping Update'
                && $mail->replyBody === 'Your package is out for delivery today.';
        });
    }

    #[RunInSeparateProcess]
    public function test_duplicate_idempotency_key_prevents_repeated_reply_dispatch(): void
    {
        Mail::fake();

        $actor = Mockery::mock(User::class)->makePartial();
        $actor->id = 5;
        $actor->shouldReceive('hasPermission')->with('customers.manage')->andReturn(true);

        $contact = new ContactMessage(['ticket_number' => 'TKT-DUP', 'email' => 'jane@example.com']);
        $contact->id = 11;

        $replyAlias = Mockery::mock('alias:App\Models\ContactReply');
        $idempQuery = Mockery::mock();
        $idempQuery->shouldReceive('where')->with('idempotency_key', 'dup-key')->once()->andReturnSelf();
        $idempQuery->shouldReceive('exists')->once()->andReturn(true);
        $replyAlias->shouldReceive('where')->with('contact_message_id', 11)->once()->andReturn($idempQuery);

        $controller = new ContactController();
        $request = Request::create('/admin/contacts/11/reply', 'POST', [
            'subject' => 'Duplicate',
            'reply_body' => 'Repeated submission.',
            'idempotency_key' => 'dup-key',
        ]);
        $request->setUserResolver(fn () => $actor);

        $response = $controller->reply($request, $contact);

        $this->assertSame(302, $response->getStatusCode());
        $this->assertStringContainsString('already submitted', (string) session('warning'));
        Mail::assertNothingQueued();
    }

    #[RunInSeparateProcess]
    public function test_mail_failure_records_failed_reply_and_does_not_leak_smtp_errors(): void
    {
        $actor = Mockery::mock(User::class)->makePartial();
        $actor->id = 5;
        $actor->shouldReceive('hasPermission')->with('customers.manage')->andReturn(true);

        $contact = new ContactMessage([
            'ticket_number' => 'TKT-FAIL',
            'name' => 'John',
            'email' => 'john@example.com',
            'message' => 'Help me',
            'status' => 'read',
        ]);
        $contact->id = 12;

        $replyAlias = Mockery::mock('alias:App\Models\ContactReply');
        $idempQuery = Mockery::mock();
        $idempQuery->shouldReceive('where')->with('idempotency_key', 'fail-key')->once()->andReturnSelf();
        $idempQuery->shouldReceive('exists')->once()->andReturn(false);
        $replyAlias->shouldReceive('where')->with('contact_message_id', 12)->once()->andReturn($idempQuery);

        $replyAlias->shouldReceive('create')
            ->twice() // once inside transaction (rolled back), once in catch block as 'failed'
            ->andReturn((object) ['id' => 91]);

        Mail::shouldReceive('to')->with('john@example.com')->once()->andThrow(new RuntimeException('SMTP password=secret_leak failed'));

        $emailLogAlias = Mockery::mock('alias:App\Models\EmailLog');
        $emailLogAlias->shouldReceive('create')
            ->once()
            ->withArgs(fn (array $data) => $data['status'] === 'failed')
            ->andReturn((object) ['id' => 92]);

        DB::shouldReceive('transaction')->once()->andReturnUsing(fn (callable $cb) => $cb());

        $controller = new ContactController();
        $request = Request::create('/admin/contacts/12/reply', 'POST', [
            'subject' => 'Follow up',
            'reply_body' => 'Checking on your request.',
            'idempotency_key' => 'fail-key',
        ]);
        $request->setUserResolver(fn () => $actor);

        $response = $controller->reply($request, $contact);

        $this->assertSame(302, $response->getStatusCode());
        $errorMsg = (string) session('error');
        $this->assertStringContainsString('Failed to send the reply email', $errorMsg);
        $this->assertStringNotContainsString('secret_leak', $errorMsg);
    }

    public function test_contact_reply_email_escapes_html_and_excludes_internal_notes(): void
    {
        $mail = new ContactReplyMail(
            ticketNumber: 'TKT-ESC',
            customerName: '<script>alert(1)</script>',
            replySubject: 'Order Status',
            replyBody: 'Hello <b>there</b>, we shipped your order.',
            originalMessage: '<img src=x onerror=alert(2)> Internal note check',
        );

        $rendered = $mail->render();

        $this->assertStringNotContainsString('<script>alert(1)</script>', $rendered);
        $this->assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;', $rendered);
        $this->assertStringContainsString('&lt;img src=x onerror=alert(2)&gt;', $rendered);
        $this->assertStringContainsString('TKT-ESC', $rendered);
    }
}
