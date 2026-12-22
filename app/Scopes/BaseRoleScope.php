<?php

namespace App\Scopes;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

abstract class BaseRoleScope
{
    abstract public function apply(Builder $query, User $user): Builder;

    protected function scopeByRelation(
        Builder $query,
        User $user,
        string $relation,
        bool $scopeDepartmentRoles = true
    ): Builder {
        return match ($user->role) {
            'university_admin' => $query->whereHas(
                $relation,
                fn (Builder $q) => $q->where('university_id', $user->university_id)
            ),
            'department_admin', 'staff_admin' => $scopeDepartmentRoles
                ? $query->whereHas(
                    $relation,
                    fn (Builder $q) => $q->where('department_id', $user->department_id)
                )
                : $query,
            default => $query,
        };
    }
}
