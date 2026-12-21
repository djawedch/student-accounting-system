<?php

namespace App\Filters;

use Illuminate\Database\Eloquent\Builder;

class DepartmentFilter extends BaseFilter
{
    public function apply(Builder $query): Builder
    {
        $this->whereLike($query, 'name', 'name');
        $this->whereHasLike($query, 'university', 'name', 'university');

        return $query;
    }
}
