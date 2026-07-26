<?php

namespace App\Services\PipelineSearch\Filters;

use App\Services\PipelineSearch\SearchFilter;
use Illuminate\Database\Eloquent\Builder;

/**
 * ?name=... — pipelines whose name contains the given text.
 */
class NameFilter implements SearchFilter
{
    public function apply(Builder $query, array $criteria): Builder
    {
        if (! isset($criteria['name'])) {
            return $query;
        }

        return $query->where('name', 'like', '%'.$criteria['name'].'%');
    }
}
