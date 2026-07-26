<?php

namespace App\Services\PipelineSearch\Filters;

use App\Services\PipelineSearch\SearchFilter;
use Illuminate\Database\Eloquent\Builder;

/**
 * ?node_type=sort — pipelines that contain at least one node of the
 * given type ("search by pipeline details").
 */
class NodeTypeFilter implements SearchFilter
{
    public function apply(Builder $query, array $criteria): Builder
    {
        if (! isset($criteria['node_type'])) {
            return $query;
        }

        return $query->whereHas('nodes', function (Builder $nodes) use ($criteria) {
            $nodes->where('type', $criteria['node_type']);
        });
    }
}
