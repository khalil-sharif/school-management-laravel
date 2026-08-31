<?php

namespace App\Models;

use App\Enums\Gender;
use App\Enums\StudentStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Student extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'guardian_id',
        'admission_number',
        'admission_date',
        'date_of_birth',
        'gender',
        'blood_group',
        'address',
        'city',
        'state',
        'postal_code',
        'previous_school',
        'medical_notes',
        'status',
        'photo',
    ];

    protected function casts(): array
    {
        return [
            'admission_date' => 'date',
            'date_of_birth' => 'date',
            'gender' => Gender::class,
            'status' => StudentStatus::class,
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function guardian(): BelongsTo
    {
        return $this->belongsTo(Guardian::class);
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class);
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class);
    }

    public function grades(): HasMany
    {
        return $this->hasMany(Grade::class);
    }

    public function fees(): HasMany
    {
        return $this->hasMany(Fee::class);
    }

    public function examResults(): HasMany
    {
        return $this->hasMany(ExamResult::class);
    }

    public function currentEnrollment(): ?Enrollment
    {
        return $this->enrollments()
            ->whereHas('academicYear', fn ($query) => $query->where('is_current', true))
            ->latest('enrollment_date')
            ->first();
    }

    public function getFullNameAttribute(): ?string
    {
        return $this->user?->name;
    }

    public function scopeActive($query)
    {
        return $query->where('status', StudentStatus::Active->value);
    }
}
