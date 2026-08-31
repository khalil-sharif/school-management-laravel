<?php

namespace App\Livewire;

use App\Enums\FeeStatus;
use App\Models\Fee;
use App\Models\Student;
use App\Services\FeeService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Component;

class FeePaymentForm extends Component
{
    public ?int $studentId = null;

    /**
     * Selected fee ids to pay.
     *
     * @var array<int, int>
     */
    public array $selected = [];

    /**
     * Per-fee amount to pay (supports partial payment): amounts[feeId] = amount.
     *
     * @var array<int, float|string>
     */
    public array $amounts = [];

    public ?string $clientSecret = null;

    public ?string $paymentIntentId = null;

    public bool $processing = false;

    public ?array $receipt = null;

    public function mount(?int $studentId = null): void
    {
        $this->studentId = $studentId;
    }

    /**
     * @return \Illuminate\Support\Collection<int, \App\Models\Student>
     */
    #[Computed]
    public function students()
    {
        return Student::query()->orderBy('first_name')->limit(500)->get();
    }

    /**
     * Outstanding fees for the selected student.
     *
     * @return \Illuminate\Support\Collection<int, \App\Models\Fee>
     */
    #[Computed]
    public function outstandingFees()
    {
        if (! $this->studentId) {
            return collect();
        }

        return Fee::query()
            ->where('student_id', $this->studentId)
            ->whereIn('status', [FeeStatus::Pending, FeeStatus::Partial, FeeStatus::Overdue])
            ->with('feeType')
            ->orderBy('due_date')
            ->get();
    }

    public function balanceFor(Fee $fee): float
    {
        return round((float) $fee->amount - (float) $fee->amount_paid, 2);
    }

    /**
     * Total selected amount to charge.
     */
    #[Computed]
    public function total(): float
    {
        return collect($this->selected)
            ->filter()
            ->keys()
            ->sum(fn ($feeId) => (float) ($this->amounts[$feeId] ?? 0));
    }

    public function updatedStudentId(): void
    {
        $this->reset(['selected', 'amounts', 'clientSecret', 'paymentIntentId', 'receipt']);
    }

    public function updatedSelected($value, $key): void
    {
        // Default the amount to the outstanding balance when a fee is selected.
        $feeId = (int) $key;
        if ($value) {
            $fee = $this->outstandingFees()->firstWhere('id', $feeId);
            if ($fee && empty($this->amounts[$feeId])) {
                $this->amounts[$feeId] = $this->balanceFor($fee);
            }
        }
    }

    public function stripeKey(): ?string
    {
        return config('services.stripe.key');
    }

    /**
     * Create a PaymentIntent server-side and hand the client secret to Stripe.js.
     */
    public function createIntent(FeeService $service): void
    {
        $lines = [];
        foreach ($this->selected as $feeId => $isSelected) {
            if (! $isSelected) {
                continue;
            }
            $amount = (float) ($this->amounts[$feeId] ?? 0);
            if ($amount > 0) {
                $lines[] = ['fee_id' => (int) $feeId, 'amount' => $amount];
            }
        }

        if (empty($lines)) {
            $this->dispatch('notify', type: 'error', message: 'Select at least one fee and an amount.');

            return;
        }

        $intent = $service->createPaymentIntent(
            studentId: $this->studentId,
            lines: $lines,
        );

        // FeeService returns the Stripe PaymentIntent (or an array-like with id + client_secret).
        $this->clientSecret = $intent['client_secret'] ?? $intent->client_secret ?? null;
        $this->paymentIntentId = $intent['id'] ?? $intent->id ?? null;

        $this->dispatch('stripe-intent-created', clientSecret: $this->clientSecret);
    }

    /**
     * Called from the browser after Stripe confirms the card payment.
     */
    public function confirmPayment(FeeService $service, string $paymentIntentId): void
    {
        $this->processing = true;

        $lines = [];
        foreach ($this->selected as $feeId => $isSelected) {
            if (! $isSelected) {
                continue;
            }
            $amount = (float) ($this->amounts[$feeId] ?? 0);
            if ($amount > 0) {
                $lines[] = ['fee_id' => (int) $feeId, 'amount' => $amount];
            }
        }

        $result = $service->recordPayment(
            studentId: $this->studentId,
            lines: $lines,
            paymentIntentId: $paymentIntentId,
            receivedBy: Auth::id(),
        );

        $this->receipt = [
            'reference' => $result['reference'] ?? $paymentIntentId,
            'amount' => $result['amount'] ?? array_sum(array_column($lines, 'amount')),
            'paid_at' => now()->format('d M Y, H:i'),
        ];

        $this->reset(['selected', 'amounts', 'clientSecret', 'paymentIntentId', 'processing']);
        unset($this->outstandingFees);

        $this->dispatch('notify', type: 'success', message: 'Payment successful. Receipt generated.');
    }

    public function render(): View
    {
        return view('livewire.fee-payment-form');
    }
}
