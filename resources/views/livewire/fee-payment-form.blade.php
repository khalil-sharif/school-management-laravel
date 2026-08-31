<div class="space-y-6">
    <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
        <label class="block text-sm font-medium text-gray-700">Student</label>
        <select wire:model.live="studentId"
            class="mt-1 block w-full max-w-md rounded-lg border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
            <option value="">Select a student…</option>
            @foreach ($this->students as $student)
                <option value="{{ $student->id }}">{{ $student->first_name }} {{ $student->last_name }} ({{ $student->admission_number }})</option>
            @endforeach
        </select>
    </div>

    {{-- Receipt --}}
    @if ($receipt)
        <div class="rounded-xl border border-green-200 bg-green-50 p-6 shadow-sm">
            <div class="flex items-start justify-between">
                <div>
                    <h3 class="text-lg font-semibold text-green-800">Payment received</h3>
                    <p class="mt-1 text-sm text-green-700">Receipt #{{ $receipt['reference'] }}</p>
                    <p class="text-sm text-green-700">Amount: {{ number_format($receipt['amount'], 2) }}</p>
                    <p class="text-sm text-green-700">Date: {{ $receipt['paid_at'] }}</p>
                </div>
                <button type="button" onclick="window.print()"
                    class="rounded-lg bg-white px-3 py-2 text-sm font-semibold text-green-700 ring-1 ring-inset ring-green-300 hover:bg-green-100">
                    Print receipt
                </button>
            </div>
        </div>
    @endif

    @if ($studentId)
        <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-4 py-3"></th>
                        <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">Fee</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">Due</th>
                        <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wide text-gray-500">Balance</th>
                        <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wide text-gray-500">Pay amount</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse ($this->outstandingFees as $fee)
                        <tr wire:key="fee-{{ $fee->id }}" class="hover:bg-gray-50">
                            <td class="px-4 py-3">
                                <input type="checkbox" wire:model.live="selected.{{ $fee->id }}"
                                    class="h-4 w-4 rounded border-gray-300 text-indigo-600 focus:ring-indigo-500" />
                            </td>
                            <td class="px-4 py-3">
                                <p class="text-sm font-medium text-gray-900">{{ $fee->feeType?->name }}</p>
                                <p class="text-xs text-gray-500">{{ $fee->status->label() }}</p>
                            </td>
                            <td class="px-4 py-3 text-sm text-gray-600">{{ \Illuminate\Support\Carbon::parse($fee->due_date)->format('d M Y') }}</td>
                            <td class="px-4 py-3 text-right text-sm font-semibold text-gray-900">{{ number_format($this->balanceFor($fee), 2) }}</td>
                            <td class="px-4 py-3 text-right">
                                <input type="number" min="0" max="{{ $this->balanceFor($fee) }}" step="0.01"
                                    wire:model.live.debounce.400ms="amounts.{{ $fee->id }}"
                                    @disabled(! ($selected[$fee->id] ?? false))
                                    class="w-28 rounded-md border-gray-300 text-right text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500 disabled:bg-gray-100" />
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-10 text-center text-sm text-gray-500">No outstanding fees. All settled.</td>
                        </tr>
                    @endforelse
                </tbody>
                @if ($this->outstandingFees->isNotEmpty())
                    <tfoot class="bg-gray-50">
                        <tr>
                            <td colspan="4" class="px-4 py-3 text-right text-sm font-semibold text-gray-700">Total to pay</td>
                            <td class="px-4 py-3 text-right text-base font-bold text-indigo-700">{{ number_format($this->total, 2) }}</td>
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>

        {{-- Stripe payment --}}
        @if ($this->total > 0)
            <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm"
                x-data="feePayment(@js($this->stripeKey()), $wire)"
                x-init="init()">
                @if ($this->stripeKey())
                    <h3 class="text-sm font-semibold text-gray-900">Card payment</h3>

                    <template x-if="!intentReady">
                        <button type="button" @click="startIntent()"
                            class="mt-3 inline-flex items-center rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-indigo-500">
                            Continue to payment ({{ number_format($this->total, 2) }})
                        </button>
                    </template>

                    <div x-show="intentReady" x-cloak class="mt-4 space-y-4">
                        <div id="stripe-payment-element" class="rounded-lg border border-gray-200 p-3"></div>
                        <p x-show="error" x-text="error" class="text-sm text-red-600"></p>
                        <button type="button" @click="pay()" :disabled="submitting"
                            class="inline-flex items-center rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-indigo-500 disabled:opacity-50">
                            <span x-show="!submitting">Pay {{ number_format($this->total, 2) }}</span>
                            <span x-show="submitting">Processing…</span>
                        </button>
                    </div>
                @else
                    <p class="text-sm text-amber-700">
                        Stripe is not configured. Set <code>STRIPE_KEY</code> and <code>STRIPE_SECRET</code> to enable card payments.
                    </p>
                @endif
            </div>
        @endif
    @endif

    @once
        @if ($this->stripeKey())
            <script src="https://js.stripe.com/v3/"></script>
        @endif
        <script>
            function feePayment(publishableKey, wire) {
                return {
                    stripe: null,
                    elements: null,
                    intentReady: false,
                    submitting: false,
                    error: null,
                    init() {
                        if (publishableKey && window.Stripe) {
                            this.stripe = window.Stripe(publishableKey);
                        }
                        // When the server creates the PaymentIntent, mount Elements.
                        wire.on('stripe-intent-created', ({ clientSecret }) => {
                            if (!clientSecret || !this.stripe) return;
                            this.elements = this.stripe.elements({ clientSecret });
                            const paymentElement = this.elements.create('payment');
                            this.intentReady = true;
                            this.$nextTick(() => paymentElement.mount('#stripe-payment-element'));
                        });
                    },
                    async startIntent() {
                        this.error = null;
                        await wire.createIntent();
                    },
                    async pay() {
                        if (!this.stripe || !this.elements) return;
                        this.submitting = true;
                        this.error = null;
                        const { error, paymentIntent } = await this.stripe.confirmPayment({
                            elements: this.elements,
                            redirect: 'if_required',
                        });
                        if (error) {
                            this.error = error.message;
                            this.submitting = false;
                            return;
                        }
                        if (paymentIntent && paymentIntent.status === 'succeeded') {
                            await wire.confirmPayment(paymentIntent.id);
                            this.intentReady = false;
                        }
                        this.submitting = false;
                    },
                };
            }
        </script>
    @endonce
</div>
