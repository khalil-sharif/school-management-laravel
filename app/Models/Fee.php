<?php

namespace App\Models;

use App\Enums\FeeStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Fee extends Model
{
    use HasFactory;

    protected $fillable = [
        'student_id',
        'fee_type_id',
        'academic_year_id',
        'amount',
        'due_date',
        'status',
        'paid_amount',
        'balance',
    ];

    protected function casts(): array
    {
        return [
            'due_date' => 'date',
            'amount' => 'decimal:2',
            'paid_amount' => 'decimal:2',
            'balance' => 'decimal:2',
            'status' => FeeStatus::class,
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (Fee $fee) {
            $fee->balance = round((float) $fee->amount - (float) $fee->paid_amount, 2);
        });
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function feeType(): BelongsTo
    {
        return $this->belongsTo(FeeType::class);
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(FeePayment::class);
    }

    public function getComputedBalanceAttribute(): float
    {
        return round((float) $this->amount - (float) $this->paid_amount, 2);
    }

    public function getIsFullyPaidAttribute(): bool
    {
        return $this->computed_balance <= 0;
    }

    public function recalculateStatus(): void
    {
        $balance = $this->computed_balance;

        if ($balance <= 0) {
            $this->status = FeeStatus::Paid;
        } elseif ((float) $this->paid_amount > 0) {
            $this->status = FeeStatus::Partial;
        } elseif ($this->due_date && $this->due_date->isPast()) {
            $this->status = FeeStatus::Overdue;
        } else {
            $this->status = FeeStatus::Pending;
        }
    }
}
