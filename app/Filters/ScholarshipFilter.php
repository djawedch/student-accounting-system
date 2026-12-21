<?php

namespace App\Filters;

use Illuminate\Database\Eloquent\Builder;

class ScholarshipFilter extends BaseFilter
{
    public function apply(Builder $query): Builder
    {
        $this->whereLike($query, 'name', 'name');
        $this->whereLike($query, 'description', 'description');

        $query
            ->when($this->request->filled('amount_min'), fn (Builder $q) => $q->where('amount', '>=', $this->request->input('amount_min')))
            ->when($this->request->filled('amount_max'), fn (Builder $q) => $q->where('amount', '<=', $this->request->input('amount_max')));

        return $query;
    }
}
