<?php

namespace App\Filters;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

abstract class BaseFilter
{
    public function __construct(protected Request $request) {}

    abstract public function apply(Builder $query): Builder;

    protected function escapeLike(mixed $value): string
    {
        return addcslashes((string) $value, '\\%_');
    }

    protected function whereLike(Builder $query, string $column, string $param): Builder
    {
        return $query->when(
            $this->request->filled($param),
            fn (Builder $q) => $q->where($column, 'like', '%'.$this->escapeLike($this->request->input($param)).'%')
        );
    }

    protected function whereHasLike(Builder $query, string $relation, string $column, string $param): Builder
    {
        return $query->when(
            $this->request->filled($param),
            fn (Builder $q) => $q->whereHas(
                $relation,
                fn (Builder $rel) => $rel->where($column, 'like', '%'.$this->escapeLike($this->request->input($param)).'%')
            )
        );
    }

    protected function whereExact(Builder $query, string $column, string $param): Builder
    {
        return $query->when(
            $this->request->filled($param),
            fn (Builder $q) => $q->where($column, $this->request->input($param))
        );
    }

    protected function whereDateFrom(Builder $query, string $column, string $param): Builder
    {
        return $query->when(
            $this->request->filled($param),
            fn (Builder $q) => $q->whereDate($column, '>=', $this->request->input($param))
        );
    }

    protected function whereDateTo(Builder $query, string $column, string $param): Builder
    {
        return $query->when(
            $this->request->filled($param),
            fn (Builder $q) => $q->whereDate($column, '<=', $this->request->input($param))
        );
    }
}
