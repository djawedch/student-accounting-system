<?php

namespace App\Filters;

use Illuminate\Database\Eloquent\Builder;

class UserFilter extends BaseFilter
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
        $this->whereExact($query, 'role', 'role');
        $this->whereHasLike($query, 'department', 'name', 'department');

        return $query;
    }
}
