<?php

namespace App\Listeners;

use App\Events\FeePaymentReceived;
use App\Services\FeeService;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Ensures every received payment carries a sequential receipt number.
 */
class GenerateReceipt implements ShouldQueue
{
    public function __construct(
        private readonly FeeService $fees,
    ) {
    }

    public function handle(FeePaymentReceived $event): void
    {
        $payment = $event->payment;

        if (empty($payment->receipt_number)) {
            $payment->receipt_number = $this->fees->generateReceiptNumber();
            $payment->save();
        }
    }
}
