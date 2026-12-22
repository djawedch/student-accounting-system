<?php

namespace App\Filters;

use Illuminate\Database\Eloquent\Builder;

class AuditLogFilter extends BaseFilter
{
    public function apply(Builder $query): Builder
    {
        $this->whereExact($query, 'user_id', 'user_id');
        $this->whereExact($query, 'event_type', 'event_type');
        $this->whereExact($query, 'model_type', 'model_type');

        $query->when(
            $this->request->filled('role'),
            fn (Builder $q) => $q->whereHas('user', fn (Builder $u) => $u->where('role', $this->request->input('role')))
        );

        $this->whereDateFrom($query, 'created_at', 'date_from');
        $this->whereDateTo($query, 'created_at', 'date_to');

        return $query;
    }
}
