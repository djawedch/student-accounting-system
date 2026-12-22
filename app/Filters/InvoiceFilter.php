<?php

namespace App\Filters;

use Illuminate\Database\Eloquent\Builder;

class InvoiceFilter extends BaseFilter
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

        $this->whereHasLike($query, 'fee', 'name', 'fee');
        $this->whereExact($query, 'status', 'status');
        $this->whereDateFrom($query, 'issued_date', 'issued_from');
        $this->whereDateTo($query, 'issued_date', 'issued_to');
        $this->whereDateFrom($query, 'due_date', 'due_from');
        $this->whereDateTo($query, 'due_date', 'due_to');

        $query
            ->when(
                $this->request->filled('amount_min'),
                fn (Builder $q) => $q->whereHas('fee', fn (Builder $f) => $f->where('amount', '>=', $this->request->input('amount_min')))
            )
            ->when(
                $this->request->filled('amount_max'),
                fn (Builder $q) => $q->whereHas('fee', fn (Builder $f) => $f->where('amount', '<=', $this->request->input('amount_max')))
            );

        return $query;
    }
}
