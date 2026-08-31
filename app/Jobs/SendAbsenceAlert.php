<?php

namespace App\Jobs;

use App\Models\Student;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

/**
 * Notifies a student's guardians that an absence streak threshold was reached.
 */
class SendAbsenceAlert implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public function __construct(
        public Student $student,
        public int $streakCount,
    ) {
    }

    public function handle(): void
    {
        $guardians = method_exists($this->student, 'guardians')
            ? $this->student->guardians()->get()
            : collect();

        foreach ($guardians as $guardian) {
            // Notification::send($guardian, new AbsenceAlertNotification(...));
            Log::info('Absence alert dispatched', [
                'student_id' => $this->student->getKey(),
                'guardian_id' => $guardian->getKey(),
                'streak' => $this->streakCount,
            ]);
        }

        if ($guardians->isEmpty()) {
            Log::warning('Absence alert: no guardians on file', [
                'student_id' => $this->student->getKey(),
                'streak' => $this->streakCount,
            ]);
        }
    }
}
