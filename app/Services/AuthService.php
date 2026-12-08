<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\ReturnStatus;
use App\Enums\UserRole;
use App\Models\ActivityLog;
use App\Models\Address;
use App\Models\CustomerProfile;
use App\Models\Role;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AuthService
{
    public function __construct(protected ?EmailOtpService $emailOtpService = null)
    {
        $this->emailOtpService ??= app(EmailOtpService::class);
    }

    public function registerCustomer(array $data): array
    {
        $expiryMinutes = (int) config('auth.otp.expiry_minutes', 15);

        ['user' => $user, 'otp_record' => $otpRecord, 'plain_otp' => $plainOtp] = DB::transaction(function () use ($data) {
            $user = User::create([
                'name' => $data['name'],
                'email' => strtolower(trim((string) $data['email'])),
                'phone' => $data['phone'] ?? null,
                'password' => Hash::make($data['password']),
                'status' => 'pending_activation',
                'activation_token' => Str::random(60),
            ]);

            $customerRole = Role::where('slug', UserRole::CUSTOMER->value)->first();
            if ($customerRole) {
                $user->roles()->syncWithoutDetaching([$customerRole->id]);
            }

            $user->customerProfile()->create([
                'gender' => $data['gender'] ?? 'unspecified',
                'preferred_currency' => $data['preferred_currency'] ?? 'USD',
                'marketing_opt_in' => $data['marketing_opt_in'] ?? false,
            ]);

            $otpData = $this->emailOtpService->createActivationOtpRecord($user, false);

            return [
                'user' => $user,
                'otp_record' => $otpData['record'],
                'plain_otp' => $otpData['plain_otp'],
            ];
        });

        event(new Registered($user));

        $otpDispatched = $this->emailOtpService->dispatchActivationOtpEmail(
            $user,
            $otpRecord,
            $plainOtp,
            $expiryMinutes,
            false
        );

        return [
            'user' => $user->load('customerProfile', 'addresses', 'roles'),
            'token' => null,
            'requires_activation' => true,
            'otp_dispatched' => $otpDispatched,
        ];
    }

    public function loginCustomer(string $email, string $password): array
    {
        $user = User::where('email', strtolower(trim($email)))->first();

        if (!$user || !Hash::check($password, $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['The provided credentials do not match our records.'],
            ]);
        }

        // Enforce strict customer-only role isolation: must hold 'customer' role and no admin/staff roles
        if (!$user->isCustomer() || $user->isAdminStaff()) {
            throw ValidationException::withMessages([
                'email' => ['The provided credentials do not match our records.'],
            ]);
        }

        if ($user->status !== 'active') {
            $statusMsg = match ($user->status) {
                'suspended' => 'Your account has been suspended. Please contact customer support.',
                'inactive' => 'Your account is inactive. Please contact customer support.',
                'pending_activation' => 'Your account requires email activation. Please enter the 6-digit verification code sent to your email on the activation page.',
                default => 'Your account is not active.',
            };
            throw ValidationException::withMessages([
                'email' => [$statusMsg],
            ]);
        }

        $token = $user->createToken('auth-token')->plainTextToken;

        return [
            'user' => $user->load('customerProfile', 'addresses', 'roles'),
            'token' => $token,
        ];
    }

    public function logout(User $user): void
    {
        $user->currentAccessToken()?->delete();
    }

    public function findOrCreateCustomerForCheckout(array $customerData): array
    {
        $email = strtolower(trim($customerData['email']));
        $user = User::where('email', $email)->first();

        if ($user) {
            throw ValidationException::withMessages([
                'email' => ["An account with email '{$email}' already exists. Please sign in to complete your order."],
            ]);
        }

        // Generate secure random password for auto-created checkout account
        $randomPassword = Str::random(16);
        $activationToken = Str::random(64);

        $user = User::create([
            'name' => trim($customerData['name']),
            'email' => $email,
            'phone' => $customerData['phone'] ?? null,
            'password' => Hash::make($randomPassword),
            'status' => 'active',
            'activation_token' => $activationToken,
        ]);

        $customerRole = Role::where('slug', UserRole::CUSTOMER->value)->first();
        if ($customerRole) {
            $user->roles()->syncWithoutDetaching([$customerRole->id]);
        }

        $user->customerProfile()->create([
            'gender' => 'unspecified',
            'preferred_currency' => 'USD',
            'marketing_opt_in' => true,
        ]);

        $token = $user->createToken('checkout-auth-token')->plainTextToken;

        return [
            'user' => $user,
            'token' => $token,
            'is_new' => true,
            'activation_token' => $user->activation_token,
        ];
    }

    public function updateProfile(User $user, array $data): User
    {
        $updates = [];
        $emailChanged = false;

        if (array_key_exists('name', $data) && $data['name'] !== null && trim((string) $data['name']) !== '') {
            $updates['name'] = trim((string) $data['name']);
        }

        if (array_key_exists('email', $data) && $data['email'] !== null && trim((string) $data['email']) !== '') {
            $normalizedEmail = strtolower(trim((string) $data['email']));
            if ($normalizedEmail !== strtolower((string) $user->email)) {
                $updates['email'] = $normalizedEmail;
                $updates['email_verified_at'] = null;
                $updates['status'] = 'pending_activation';
                $emailChanged = true;
            }
        }

        if (array_key_exists('phone', $data)) {
            $trimmedPhone = $data['phone'] !== null ? trim((string) $data['phone']) : '';
            $updates['phone'] = $trimmedPhone !== '' ? $trimmedPhone : null;
        }

        if (array_key_exists('avatar', $data)) {
            $updates['avatar'] = $data['avatar'] ?: null;
        }

        DB::transaction(function () use ($user, $updates, $data, $emailChanged) {
            if (! empty($updates)) {
                $user->update($updates);
            }

            if ($emailChanged) {
                $user->tokens()->delete();
            }

            $profileUpdates = array_filter([
                'date_of_birth' => $data['date_of_birth'] ?? null,
                'gender' => $data['gender'] ?? null,
                'preferred_currency' => isset($data['preferred_currency']) && trim((string) $data['preferred_currency']) !== ''
                    ? strtoupper(trim((string) $data['preferred_currency']))
                    : null,
                'marketing_opt_in' => $data['marketing_opt_in'] ?? null,
            ], fn ($v) => $v !== null);

            if (! empty($profileUpdates)) {
                $user->customerProfile()->updateOrCreate(
                    ['user_id' => $user->id],
                    $profileUpdates
                );
            }
        });

        if ($emailChanged) {
            $this->emailOtpService->issueActivationOtp($user, false, false);
        }

        return $user->fresh(['customerProfile', 'addresses', 'roles']);
    }

    public function changePassword(User $user, string $currentPassword, string $newPassword): void
    {
        if (!Hash::check($currentPassword, $user->password)) {
            throw ValidationException::withMessages([
                'current_password' => ['The current password entered is incorrect.'],
            ]);
        }

        $user->update([
            'password' => Hash::make($newPassword),
        ]);

        // Revoke all tokens except the current one if desired
        $user->tokens()->where('id', '!=', $user->currentAccessToken()?->id)->delete();
    }

    public function addAddress(User $user, array $data): Address
    {
        $payload = array_intersect_key($data, array_flip([
            'first_name',
            'last_name',
            'company',
            'street',
            'apartment',
            'city',
            'state',
            'zip_code',
            'country',
            'phone',
            'is_default_shipping',
            'is_default_billing',
        ]));

        return DB::transaction(function () use ($user, $payload) {
            User::where('id', $user->id)->lockForUpdate()->first();

            $isFirstAddress = ! $user->addresses()->exists();
            if ($isFirstAddress) {
                $payload['is_default_shipping'] = true;
            }

            if (! empty($payload['is_default_shipping'])) {
                $user->addresses()->update(['is_default_shipping' => false]);
            }
            if (! empty($payload['is_default_billing'])) {
                $user->addresses()->update(['is_default_billing' => false]);
            }

            return $user->addresses()->create($payload);
        }, 3);
    }

    public function updateAddress(User $user, int $addressId, array $data): Address
    {
        $payload = array_intersect_key($data, array_flip([
            'first_name',
            'last_name',
            'company',
            'street',
            'apartment',
            'city',
            'state',
            'zip_code',
            'country',
            'phone',
            'is_default_shipping',
            'is_default_billing',
        ]));

        return DB::transaction(function () use ($user, $addressId, $payload) {
            User::where('id', $user->id)->lockForUpdate()->first();

            $address = $user->addresses()->findOrFail($addressId);

            if (! empty($payload['is_default_shipping'])) {
                $user->addresses()->where('id', '!=', $addressId)->update(['is_default_shipping' => false]);
            }
            if (! empty($payload['is_default_billing'])) {
                $user->addresses()->where('id', '!=', $addressId)->update(['is_default_billing' => false]);
            }

            $address->update($payload);
            return $address;
        }, 3);
    }

    public function deleteAddress(User $user, int $addressId): void
    {
        DB::transaction(function () use ($user, $addressId) {
            User::where('id', $user->id)->lockForUpdate()->first();

            $address = $user->addresses()->findOrFail($addressId);
            $wasDefaultShipping = (bool) $address->is_default_shipping;
            $wasDefaultBilling = (bool) $address->is_default_billing;

            $address->delete();

            if ($wasDefaultShipping || $wasDefaultBilling) {
                $replacement = $user->addresses()->latest('id')->first();
                if ($replacement) {
                    $promote = [];
                    if ($wasDefaultShipping) {
                        $promote['is_default_shipping'] = true;
                    }
                    if ($wasDefaultBilling) {
                        $promote['is_default_billing'] = true;
                    }
                    $replacement->update($promote);
                }
            }
        }, 3);
    }

    public function requestAccountDeletion(User $user, string $currentPassword): User
    {
        if (! $user->isCustomer() || $user->isAdminStaff()) {
            throw ValidationException::withMessages([
                'account' => ['Account deletion requests are not available for this account.'],
            ]);
        }

        if (! Hash::check($currentPassword, $user->password)) {
            throw ValidationException::withMessages([
                'current_password' => ['The provided password is incorrect.'],
            ]);
        }

        return DB::transaction(function () use ($user) {
            $lockedUser = User::where('id', $user->id)->lockForUpdate()->firstOrFail();

            if (! $lockedUser->isCustomer() || $lockedUser->isAdminStaff()) {
                throw ValidationException::withMessages([
                    'account' => ['Account deletion requests are not available for this account.'],
                ]);
            }

            if ($lockedUser->deletion_requested_at !== null) {
                throw ValidationException::withMessages([
                    'account' => ['An account deletion request is already pending administrative review.'],
                ]);
            }

            $hasActiveOrders = $lockedUser->orders()
                ->whereNotIn('status', [
                    OrderStatus::DELIVERED->value,
                    OrderStatus::CANCELLED->value,
                ])
                ->exists();

            if ($hasActiveOrders) {
                throw ValidationException::withMessages([
                    'account' => ['Account deletion cannot be requested while you have active orders in progress.'],
                ]);
            }

            $hasActiveReturns = $lockedUser->returnRequests()
                ->whereNotIn('status', [
                    ReturnStatus::REFUNDED->value,
                    ReturnStatus::REJECTED->value,
                    ReturnStatus::COMPLETED->value,
                ])
                ->exists();

            if ($hasActiveReturns) {
                throw ValidationException::withMessages([
                    'account' => ['Account deletion cannot be requested while you have open return or refund requests.'],
                ]);
            }

            $requestedAt = now();

            $lockedUser->update([
                'deletion_requested_at' => $requestedAt,
            ]);

            ActivityLog::log(
                'user.deletion_requested',
                'Customer submitted an account deletion request for administrative review.',
                $lockedUser,
                [
                    'user_id' => $lockedUser->id,
                    'deletion_requested_at' => $requestedAt->toISOString(),
                ],
                $lockedUser->id
            );

            return $lockedUser->fresh();
        }, 3);
    }
}

