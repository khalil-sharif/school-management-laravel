<?php

namespace App\Providers;

use App\Events\AttendanceMarked;
use App\Events\FeePaymentReceived;
use App\Events\GradePublished;
use App\Events\StudentEnrolled;
use App\Listeners\AssignDefaultFees;
use App\Listeners\CheckAbsenceStreak;
use App\Listeners\CreateStudentPortalAccount;
use App\Listeners\GenerateReceipt;
use App\Listeners\NotifyParent;
use App\Listeners\NotifyStudentAndParent;
use App\Listeners\SendPaymentConfirmation;
use App\Listeners\UpdateClassRankings;
use App\Listeners\UpdateFeeStatus;
use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;

class EventServiceProvider extends ServiceProvider
{
    /**
     * The event-to-listener mappings for the application.
     *
     * @var array<class-string, array<int, class-string>>
     */
    protected $listen = [
        StudentEnrolled::class => [
            AssignDefaultFees::class,
            CreateStudentPortalAccount::class,
            NotifyParent::class,
        ],
        AttendanceMarked::class => [
            CheckAbsenceStreak::class,
        ],
        GradePublished::class => [
            NotifyStudentAndParent::class,
            UpdateClassRankings::class,
        ],
        FeePaymentReceived::class => [
            GenerateReceipt::class,
            UpdateFeeStatus::class,
            SendPaymentConfirmation::class,
        ],
    ];

    /**
     * Register any events for your application.
     */
    public function boot(): void
    {
        //
    }

    /**
     * Determine if events and listeners should be automatically discovered.
     */
    public function shouldDiscoverEvents(): bool
    {
        return false;
    }
}
