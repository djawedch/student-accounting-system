<?php

namespace App\Policies;

use App\Models\ScholarshipAward;
use App\Models\User;

class ScholarshipAwardPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole(['super_admin', 'university_admin', 'department_admin', 'staff_admin']);
    }

    public function view(User $user, ScholarshipAward $award): bool
    {
        return $this->canAccessAward($user, $award);
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function update(User $user, ScholarshipAward $award): bool
    {
        if ($user->role === 'staff_admin') {
            return false;
        }

        return $this->canAccessAward($user, $award);
    }

    public function delete(User $user, ScholarshipAward $award): bool
    {
        return false;
    }

    protected function canAccessAward(User $user, ScholarshipAward $award): bool
    {
        $studentUser = $award->student?->user;

        if (! $studentUser) {
            return false;
        }

        if ($user->role === 'super_admin') {
            return true;
        }

        if ($user->role === 'university_admin') {
            return $studentUser->university_id === $user->university_id;
        }

        if ($user->hasRole(['department_admin', 'staff_admin'])) {
            return $studentUser->department_id === $user->department_id;
        }

        return false;
    }
}
