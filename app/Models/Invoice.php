<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property Carbon|null $issued_date
 * @property Carbon|null $due_date
 */
class Invoice extends Model
{
    use HasFactory;

    protected $fillable = [
        'student_id',
        'fee_id',
        'status',
        'issued_date',
        'due_date',
    ];

    protected function casts(): array
    {
        return [
            'issued_date' => 'date',
            'due_date' => 'date',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Student, $this>
     */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    /**
     * @return BelongsTo<Fee, $this>
     */
    public function fee(): BelongsTo
    {
        return $this->belongsTo(Fee::class);
    }

    /**
     * @return HasMany<Payment, $this>
     */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function totalPaid(): float
    {
        if ($this->relationLoaded('payments')) {
            return round((float) $this->payments->sum('amount'), 2);
        }

        return round((float) $this->payments()->sum('amount'), 2);
    }

    public function remainingAmount(): float
    {
        $feeAmount = (float) ($this->fee->amount ?? 0);

        return max(0.0, round($feeAmount - $this->totalPaid(), 2));
    }

    public function recalculateStatus(): string
    {
        if ($this->status === 'cancelled') {
            return 'cancelled';
        }

        $feeAmount = (float) ($this->fee->amount ?? 0);
        $paid = round((float) $this->payments()->sum('amount'), 2);

        if ($paid >= $feeAmount && $feeAmount > 0) {
            return 'paid';
        }

        if ($paid > 0) {
            return 'partially_paid';
        }

        if ($this->due_date && $this->due_date->isPast()) {
            return 'overdue';
        }

        return 'unpaid';
    }

    public function getTotalPaidAttribute(): float
    {
        return $this->totalPaid();
    }

    public function getRemainingAmountAttribute(): float
    {
        return round((float) ($this->fee->amount ?? 0) - $this->totalPaid(), 2);
    }
}
