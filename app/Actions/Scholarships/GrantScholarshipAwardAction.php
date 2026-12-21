<?php

namespace App\Actions\Scholarships;

use App\Models\ScholarshipAward;
use Illuminate\Support\Facades\DB;

class GrantScholarshipAwardAction
{
    /**
     * @param  array<int, int|string>  $studentIds
     * @param  array<int, int|string>  $scholarshipIds
     * @param  array{grant_date: string, end_date?: string|null, reference?: string|null}  $attributes
     * @return array{created: int, awards: array<int, ScholarshipAward>}
     */
    public function execute(array $studentIds, array $scholarshipIds, array $attributes): array
    {
        return DB::transaction(function () use ($studentIds, $scholarshipIds, $attributes): array {
            $awards = [];

            foreach ($studentIds as $studentId) {
                foreach ($scholarshipIds as $scholarshipId) {
                    $awards[] = ScholarshipAward::create([
                        'student_id' => $studentId,
                        'scholarship_id' => $scholarshipId,
                        'grant_date' => $attributes['grant_date'],
                        'end_date' => $attributes['end_date'] ?? null,
                        'status' => 'awarded',
                        'paid_at' => null,
                        'reference' => $attributes['reference'] ?? null,
                    ]);
                }
            }

            return [
                'created' => count($awards),
                'awards' => $awards,
            ];
        });
    }
}
