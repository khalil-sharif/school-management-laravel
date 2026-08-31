<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Grade extends Model
{
    use HasFactory;

    protected $fillable = [
        'student_id',
        'subject_id',
        'grade_category_id',
        'academic_year_id',
        'marks_obtained',
        'max_marks',
        'percentage',
        'letter_grade',
        'remarks',
    ];

    protected function casts(): array
    {
        return [
            'marks_obtained' => 'decimal:2',
            'max_marks' => 'decimal:2',
            'percentage' => 'decimal:2',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (Grade $grade) {
            if ($grade->max_marks > 0) {
                $grade->percentage = round(($grade->marks_obtained / $grade->max_marks) * 100, 2);
                $grade->letter_grade = static::letterFor((float) $grade->percentage);
            }
        });
    }

    public static function letterFor(float $percentage): string
    {
        return match (true) {
            $percentage >= 90 => 'A+',
            $percentage >= 80 => 'A',
            $percentage >= 70 => 'B',
            $percentage >= 60 => 'C',
            $percentage >= 50 => 'D',
            default => 'F',
        };
    }

    public function getComputedPercentageAttribute(): ?float
    {
        if (! $this->max_marks) {
            return null;
        }

        return round(((float) $this->marks_obtained / (float) $this->max_marks) * 100, 2);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    public function gradeCategory(): BelongsTo
    {
        return $this->belongsTo(GradeCategory::class);
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }
}
