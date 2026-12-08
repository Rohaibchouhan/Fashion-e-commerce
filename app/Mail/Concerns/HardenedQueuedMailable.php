<?php

namespace App\Mail\Concerns;

use Illuminate\Support\Facades\Log;
use Throwable;

trait HardenedQueuedMailable
{
    public int $tries = 3;

    public int $timeout = 30;

    public bool $failOnTimeout = true;

    /**
     * @return array<int, int>
     */
    public function backoff(): array
    {
        return [10, 30, 60];
    }

    public function failed(Throwable $exception): void
    {
        Log::error('Queued email failed permanently after retries.', [
            'mailable' => static::class,
            'error_class' => $exception::class,
        ]);

        $this->onPermanentFailure($exception);
    }

    protected function onPermanentFailure(Throwable $exception): void
    {
        // Override in specific Mailables to update domain records on permanent failure.
    }
}
