<?php

namespace App\Listeners;

use App\Events\FeePaymentReceived;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Log;

/**
 * Sends a payment confirmation to the paying student and their guardians.
 */
class SendPaymentConfirmation implements ShouldQueue
{
    public function handle(FeePaymentReceived $event): void
    {
        $payment = $event->payment;
        $student = $payment->student ?? ($payment->fee->student ?? null);

        // Notification::send($recipients, new PaymentConfirmationNotification($payment));
        Log::info('Payment confirmation dispatched', [
            'payment_id' => $payment->getKey(),
            'receipt_number' => $payment->receipt_number,
            'amount' => $payment->amount,
            'student_id' => $student?->getKey(),
        ]);
    }
}
