<?php

namespace App\Listeners;

use App\Enums\FeeStatus;
use App\Events\FeePaymentReceived;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Reconciles the parent fee's status from its running balance after a payment.
 */
class UpdateFeeStatus implements ShouldQueue
{
    public function handle(FeePaymentReceived $event): void
    {
        $fee = $event->payment->fee ?? null;
        if (! $fee) {
            return;
        }

        $balance = (float) $fee->balance;

        $fee->status = match (true) {
            $balance <= 0 => FeeStatus::Paid,
            $balance < (float) $fee->amount => FeeStatus::Partial,
            default => FeeStatus::Pending,
        };

        $fee->save();
    }
}
