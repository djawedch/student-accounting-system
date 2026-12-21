<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property Carbon|null $grant_date
 * @property Carbon|null $end_date
 * @property Carbon|null $paid_at
 */
class ScholarshipAward extends Model
{
    use HasFactory;

    protected $table = 'scholarship_awards';

    protected $fillable = [
        'student_id',
        'scholarship_id',
        'grant_date',
        'end_date',
        'status',
        'paid_at',
        'reference',
    ];

    protected function casts(): array
    {
        return [
            'grant_date' => 'date',
            'end_date' => 'date',
            'paid_at' => 'date',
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
     * @return BelongsTo<Scholarship, $this>
     */
    public function scholarship(): BelongsTo
    {
        return $this->belongsTo(Scholarship::class);
    }
}
