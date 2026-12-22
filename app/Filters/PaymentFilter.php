<?php

namespace App\Filters;

use Illuminate\Database\Eloquent\Builder;

class PaymentFilter extends BaseFilter
{
    public function apply(Builder $query): Builder
    {
        $query->when(
            $this->request->filled('student'),
            function (Builder $q): void {
                $term = '%'.$this->escapeLike($this->request->input('student')).'%';
                $q->whereHas(
                    'invoice.student.user',
                    fn (Builder $u) => $u->where('first_name', 'like', $term)
                        ->orWhere('last_name', 'like', $term)
                );
            }
        );

        $this->whereExact($query, 'invoice_id', 'invoice_id');
        $this->whereExact($query, 'payment_method', 'payment_method');

        $query
            ->when($this->request->filled('amount_min'), fn (Builder $q) => $q->where('amount', '>=', $this->request->input('amount_min')))
            ->when($this->request->filled('amount_max'), fn (Builder $q) => $q->where('amount', '<=', $this->request->input('amount_max')));

        $this->whereDateFrom($query, 'payment_date', 'date_from');
        $this->whereDateTo($query, 'payment_date', 'date_to');
        $this->whereLike($query, 'reference', 'reference');

        return $query;
    }
}
