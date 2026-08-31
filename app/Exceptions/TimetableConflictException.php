<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Thrown when a timetable slot assignment violates a scheduling constraint
 * (teacher/room/section double-booking, consecutive-period limits, or break rules).
 */
class TimetableConflictException extends RuntimeException
{
    public static function teacherDoubleBooked(int $teacherId, string $day, int $periodId): self
    {
        return new self("Teacher #{$teacherId} is already scheduled on {$day} during period #{$periodId}.");
    }

    public static function roomDoubleBooked(string $room, string $day, int $periodId): self
    {
        return new self("Room '{$room}' is already occupied on {$day} during period #{$periodId}.");
    }

    public static function sectionDoubleBooked(int $sectionId, string $day, int $periodId): self
    {
        return new self("Section #{$sectionId} already has a class on {$day} during period #{$periodId}.");
    }

    public static function consecutiveLimitReached(int $subjectId, int $limit): self
    {
        return new self("Subject #{$subjectId} exceeds the consecutive-period limit of {$limit}.");
    }

    public static function breakPeriod(int $periodId): self
    {
        return new self("Period #{$periodId} is a break period and cannot be assigned a class.");
    }
}
