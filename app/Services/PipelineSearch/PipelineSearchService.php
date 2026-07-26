<?php

namespace App\Services\PipelineSearch;

use App\Services\PipelineSearch\Filters\FieldValueFilter;
use App\Services\PipelineSearch\Filters\NameFilter;
use App\Services\PipelineSearch\Filters\NodeTypeFilter;
use Illuminate\Database\Eloquent\Builder;

/**
 * Applies every registered search filter to the pipeline query.
 * Filters whose parameter is absent leave the query untouched,
 * so any combination of criteria works.
 */
class PipelineSearchService
{
    /** @var array<int, SearchFilter> */
    private readonly array $filters;

    public function __construct()
    {
        $this->filters = [
            new NameFilter,
            new NodeTypeFilter,
            new FieldValueFilter,
        ];
    }

    /**
     * @param  array<string, mixed>  $criteria  validated query parameters
     */
    public function apply(Builder $query, array $criteria): Builder
    {
        foreach ($this->filters as $filter) {
            $query = $filter->apply($query, $criteria);
        }

        return $query;
    }
}
