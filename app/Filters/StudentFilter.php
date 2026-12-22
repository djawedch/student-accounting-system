<?php

namespace App\Filters;

use Illuminate\Database\Eloquent\Builder;

class StudentFilter extends BaseFilter
{
    public function apply(Builder $query): Builder
    {
        $query->when(
            $this->request->filled('name'),
            function (Builder $q): void {
                $term = '%'.$this->escapeLike($this->request->input('name')).'%';
                $q->where(
                    fn (Builder $u) => $u->where('first_name', 'like', $term)
                        ->orWhere('last_name', 'like', $term)
                );
            }
        );

        $this->whereLike($query, 'email', 'email');
        $this->whereHasLike($query, 'department', 'name', 'department');
        $this->whereHasLike($query, 'department.university', 'name', 'university');
        $this->whereHasLike($query, 'student', 'level', 'level');

        $query->when(
            $this->request->filled('study_system'),
            fn (Builder $q) => $q->whereHas('student', fn (Builder $s) => $s->where('study_system', $this->request->input('study_system')))
        );

        $this->whereHasLike($query, 'student', 'academic_year', 'academic_year');
        $this->whereExact($query, 'is_active', 'is_active');

        return $query;
    }
}
