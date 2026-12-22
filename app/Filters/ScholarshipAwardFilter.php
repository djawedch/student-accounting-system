<?php

namespace App\Filters;

use Illuminate\Database\Eloquent\Builder;

class ScholarshipAwardFilter extends BaseFilter
{
    public function apply(Builder $query): Builder
    {
        $query->when(
            $this->request->filled('student'),
            function (Builder $q): void {
                $term = '%'.$this->escapeLike($this->request->input('student')).'%';
                $q->whereHas(
                    'student.user',
                    fn (Builder $u) => $u->where('first_name', 'like', $term)
                        ->orWhere('last_name', 'like', $term)
                );
            }
        );

        $this->whereHasLike($query, 'scholarship', 'name', 'scholarship');
        $this->whereExact($query, 'status', 'status');
        $this->whereDateFrom($query, 'grant_date', 'grant_from');
        $this->whereDateTo($query, 'grant_date', 'grant_to');
        $this->whereDateFrom($query, 'paid_at', 'paid_from');
        $this->whereDateTo($query, 'paid_at', 'paid_to');
        $this->whereLike($query, 'reference', 'reference');

        return $query;
    }
}
