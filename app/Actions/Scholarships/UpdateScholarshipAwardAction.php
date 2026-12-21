<?php

namespace App\Actions\Scholarships;

use App\Models\ScholarshipAward;
use Illuminate\Support\Facades\DB;

class UpdateScholarshipAwardAction
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function execute(ScholarshipAward $award, array $data): ScholarshipAward
    {
        return DB::transaction(function () use ($award, $data): ScholarshipAward {
            $lockedAward = ScholarshipAward::lockForUpdate()->findOrFail($award->id);

            if (($data['status'] ?? $lockedAward->status) === 'paid' && empty($data['paid_at'])) {
                $data['paid_at'] = $lockedAward->paid_at?->toDateString() ?? now()->toDateString();
            }

            $lockedAward->update($data);

            return $lockedAward->fresh();
        });
    }
}
