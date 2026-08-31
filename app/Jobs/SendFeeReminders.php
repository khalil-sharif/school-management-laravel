<?php

namespace App\Jobs;

use App\Enums\FeeStatus;
use App\Models\Fee;
use App\Services\FeeService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

/**
 * Daily job: flags overdue fees and reminds guardians about upcoming and
 * overdue balances.
 */
class SendFeeReminders implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public function handle(FeeService $fees): void
    {
        $fees->detectOverdue();

        $daysBefore = (int) config('school.fees.reminder_days_before_due', 3);
        $windowEnd = now()->addDays($daysBefore)->toDateString();

        $upcoming = Fee::query()
            ->whereIn('status', [FeeStatus::Pending, FeeStatus::Partial])
            ->whereDate('due_date', '>=', now()->toDateString())
            ->whereDate('due_date', '<=', $windowEnd)
            ->where('balance', '>', 0)
            ->get();

        $overdue = Fee::query()
            ->where('status', FeeStatus::Overdue)
            ->where('balance', '>', 0)
            ->get();

        foreach ($upcoming as $fee) {
            $this->notify($fee, 'upcoming');
        }

        foreach ($overdue as $fee) {
            $this->notify($fee, 'overdue');
        }
    }

    private function notify(Fee $fee, string $kind): void
    {
        // Notification::send($guardians, new FeeReminderNotification($fee, $kind));
        Log::info('Fee reminder dispatched', [
            'fee_id' => $fee->getKey(),
            'student_id' => $fee->student_id,
            'kind' => $kind,
            'balance' => $fee->balance,
            'due_date' => $fee->due_date,
        ]);
    }
}
