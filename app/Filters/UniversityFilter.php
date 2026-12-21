<?php

namespace App\Filters;

use Illuminate\Database\Eloquent\Builder;

class UniversityFilter extends BaseFilter
{
    public function apply(Builder $query): Builder
    {
        $this->whereLike($query, 'name', 'name');
        $this->whereLike($query, 'city', 'city');

        return $query;
    }
}
