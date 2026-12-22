<?php

namespace App\Scopes;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

class PaymentRoleScope extends BaseRoleScope
{
    public function apply(Builder $query, User $user): Builder
    {
        return $this->scopeByRelation($query, $user, 'invoice.student.user');
    }
}
