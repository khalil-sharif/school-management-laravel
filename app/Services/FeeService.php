<?php

namespace App\Services;

use App\Enums\FeeStatus;
use App\Events\FeePaymentReceived;
use App\Models\AcademicYear;
use App\Models\Fee;
use App\Models\FeePayment;
use App\Models\FeeType;
use App\Models\Student;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Generates fees, processes (partial) payments, flags overdue balances and
 * produces financial summaries.
 */
class FeeService
{
    /**
     * Create fee rows for a student from every FeeType applicable to their
     * class for the given academic year. Idempotent per fee-type/year.
     *
     * @return Collection<int, Fee>
     */
    public function generateFeesForStudent(Student $student, AcademicYear $academicYear): Collection
    {
        return DB::transaction(function () use ($student, $academicYear) {
            $feeTypes = FeeType::query()
                ->where(function ($q) use ($student) {
                    $q->whereNull('class_room_id')
                        ->orWhere('class_room_id', $student->class_room_id);
                })
                ->get();

            $created = collect();

            foreach ($feeTypes as $feeType) {
                $fee = Fee::firstOrCreate(
                    [
                        'student_id' => $student->getKey(),
                        'fee_type_id' => $feeType->getKey(),
                        'academic_year_id' => $academicYear->getKey(),
                    ],
                    [
                        'amount' => $feeType->amount,
                        'paid_amount' => 0,
                        'balance' => $feeType->amount,
                        'status' => FeeStatus::Pending,
                        'due_date' => $feeType->due_date ?? now()->addMonth()->toDateString(),
                    ]
                );

                $created->push($fee);
            }

            return $created;
        });
    }

    /**
     * Apply a payment (full or partial) to a fee, updating paid_amount,
     * balance and status, and recording a FeePayment. Dispatches
     * FeePaymentReceived so a receipt can be generated downstream.
     */
    public function processPayment(Fee $fee, float $amount, string $method, ?string $txn = null): FeePayment
    {
        if ($amount <= 0) {
            throw new InvalidArgumentException('Payment amount must be positive.');
        }

        return DB::transaction(function () use ($fee, $amount, $method, $txn) {
            $fee = Fee::query()->lockForUpdate()->findOrFail($fee->getKey());

            $balance = (float) $fee->balance;
            if ($amount > $balance) {
                throw new InvalidArgumentException(
                    "Payment ({$amount}) exceeds outstanding balance ({$balance})."
                );
            }

            $newPaid = (float) $fee->paid_amount + $amount;
            $newBalance = round((float) $fee->amount - $newPaid, 2);

            $fee->paid_amount = $newPaid;
            $fee->balance = $newBalance;
            $fee->status = $newBalance <= 0
                ? FeeStatus::Paid
                : FeeStatus::Partial;
            $fee->save();

            $payment = FeePayment::create([
                'fee_id' => $fee->getKey(),
                'student_id' => $fee->student_id,
                'amount' => $amount,
                'method' => $method,
                'transaction_reference' => $txn,
                'receipt_number' => $this->generateReceiptNumber(),
                'paid_at' => now(),
            ]);

            FeePaymentReceived::dispatch($payment);

            return $payment;
        });
    }

    /**
     * Flag all fees with an outstanding balance past their due date as overdue.
     *
     * @return int number of fees updated
     */
    public function detectOverdue(): int
    {
        return Fee::query()
            ->whereIn('status', [FeeStatus::Pending, FeeStatus::Partial])
            ->whereDate('due_date', '<', now()->toDateString())
            ->where('balance', '>', 0)
            ->update(['status' => FeeStatus::Overdue]);
    }

    /**
     * Produce the next sequential receipt number, e.g. "RCP-000001".
     */
    public function generateReceiptNumber(): string
    {
        $prefix = config('school.fees.receipt_prefix', 'RCP-');
        $padding = (int) config('school.fees.receipt_padding', 6);

        return DB::transaction(function () use ($prefix, $padding) {
            $last = FeePayment::query()
                ->where('receipt_number', 'like', $prefix . '%')
                ->lockForUpdate()
                ->orderByDesc('id')
                ->value('receipt_number');

            $next = 1;
            if ($last !== null) {
                $next = ((int) substr($last, strlen($prefix))) + 1;
            }

            return $prefix . str_pad((string) $next, $padding, '0', STR_PAD_LEFT);
        });
    }

    /**
     * Collected-vs-pending summary for an academic year.
     *
     * @return array{total:float, collected:float, pending:float, overdue:float, count:int}
     */
    public function financialSummary(AcademicYear $academicYear): array
    {
        $fees = Fee::query()
            ->where('academic_year_id', $academicYear->getKey())
            ->get(['amount', 'paid_amount', 'balance', 'status']);

        $overdue = $fees
            ->where('status', FeeStatus::Overdue)
            ->sum(fn (Fee $f) => (float) $f->balance);

        return [
            'total' => round((float) $fees->sum('amount'), 2),
            'collected' => round((float) $fees->sum('paid_amount'), 2),
            'pending' => round((float) $fees->sum('balance'), 2),
            'overdue' => round((float) $overdue, 2),
            'count' => $fees->count(),
        ];
    }

    /**
     * Create a Stripe PaymentIntent for the selected outstanding fee lines.
     *
     * @param  array<int, array{fee_id:int, amount:float}>  $lines
     * @return array{id:string, client_secret:string, amount:float}
     */
    public function createPaymentIntent(int $studentId, array $lines): array
    {
        $total = round(array_sum(array_column($lines, 'amount')), 2);

        if ($total <= 0) {
            throw new InvalidArgumentException('Payment total must be greater than zero.');
        }

        $stripe = new \Stripe\StripeClient((string) config('services.stripe.secret'));

        $intent = $stripe->paymentIntents->create([
            'amount' => (int) round($total * 100),
            'currency' => (string) config('services.stripe.currency', 'usd'),
            'automatic_payment_methods' => ['enabled' => true],
            'metadata' => [
                'student_id' => $studentId,
                'fee_ids' => implode(',', array_column($lines, 'fee_id')),
            ],
        ]);

        return [
            'id' => $intent->id,
            'client_secret' => $intent->client_secret,
            'amount' => $total,
        ];
    }

    /**
     * Apply a confirmed Stripe payment across the selected fee lines.
     *
     * @param  array<int, array{fee_id:int, amount:float}>  $lines
     * @return array{reference:string, amount:float, payments:array<int, FeePayment>}
     */
    public function recordPayment(int $studentId, array $lines, string $paymentIntentId, ?int $receivedBy = null): array
    {
        return DB::transaction(function () use ($lines, $paymentIntentId) {
            $payments = [];
            $total = 0.0;

            foreach ($lines as $line) {
                $fee = Fee::findOrFail($line['fee_id']);
                $amount = round((float) $line['amount'], 2);
                $payments[] = $this->processPayment($fee, $amount, 'stripe', $paymentIntentId);
                $total += $amount;
            }

            return [
                'reference' => $paymentIntentId,
                'amount' => round($total, 2),
                'payments' => $payments,
            ];
        });
    }
}
