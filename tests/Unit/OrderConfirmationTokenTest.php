<?php

namespace Tests\Unit;

require_once __DIR__ . '/../TestCase.php';

use App\Models\Order;
use Carbon\Carbon;
use Tests\TestCase;

class OrderConfirmationTokenTest extends TestCase
{
    private function makeInMemoryOrder(): Order
    {
        return new class extends Order {
            public function saveQuietly(array $options = []): bool
            {
                return true;
            }
        };
    }

    public function test_issued_token_is_high_entropy_stored_hashed_and_verifies(): void
    {
        $order = $this->makeInMemoryOrder();
        $plainToken = $order->issueConfirmationToken(24);

        $this->assertSame(64, strlen($plainToken));
        $this->assertNotSame($plainToken, $order->confirmation_token_hash);
        $this->assertSame(hash('sha256', $plainToken), $order->confirmation_token_hash);
        $this->assertTrue($order->verifyConfirmationToken($plainToken));
    }

    public function test_invalid_and_empty_tokens_are_rejected(): void
    {
        $order = $this->makeInMemoryOrder();
        $plainToken = $order->issueConfirmationToken(24);

        $this->assertFalse($order->verifyConfirmationToken(''));
        $this->assertFalse($order->verifyConfirmationToken('   '));
        $this->assertFalse($order->verifyConfirmationToken(str_repeat('0', 64)));
        $this->assertFalse($order->verifyConfirmationToken($plainToken . 'a'));
    }

    public function test_expired_token_is_rejected(): void
    {
        $order = $this->makeInMemoryOrder();
        $plainToken = $order->issueConfirmationToken(24);

        $order->confirmation_token_expires_at = Carbon::now()->subMinute();
        $this->assertFalse($order->verifyConfirmationToken($plainToken));
    }

    public function test_revoked_token_is_rejected(): void
    {
        $order = $this->makeInMemoryOrder();
        $plainToken = $order->issueConfirmationToken(24);

        $this->assertTrue($order->verifyConfirmationToken($plainToken));
        $order->revokeConfirmationToken();
        $this->assertNotNull($order->confirmation_token_revoked_at);
        $this->assertFalse($order->verifyConfirmationToken($plainToken));
    }

    public function test_confirmation_token_fields_are_hidden_from_serialization(): void
    {
        $order = $this->makeInMemoryOrder();
        $order->issueConfirmationToken(24);
        $serialized = $order->toArray();

        $this->assertArrayNotHasKey('confirmation_token_hash', $serialized);
        $this->assertArrayNotHasKey('confirmation_token_expires_at', $serialized);
        $this->assertArrayNotHasKey('confirmation_token_revoked_at', $serialized);
    }
}
