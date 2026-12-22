<?php

namespace App\Filters;

use Illuminate\Database\Eloquent\Builder;

class FeeFilter extends BaseFilter
{
    public function apply(Builder $query): Builder
    {
        $this->whereLike($query, 'name', 'name');
        $this->whereHasLike($query, 'department', 'name', 'department');
        $this->whereHasLike($query, 'department.university', 'name', 'university');

        $query
            ->when($this->request->filled('amount_min'), fn (Builder $q) => $q->where('amount', '>=', $this->request->input('amount_min')))
            ->when($this->request->filled('amount_max'), fn (Builder $q) => $q->where('amount', '<=', $this->request->input('amount_max')));

        $this->whereLike($query, 'academic_year', 'academic_year');

        return $query;
    }
}
