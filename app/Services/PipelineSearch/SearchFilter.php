<?php

namespace App\Services\PipelineSearch;

use Illuminate\Database\Eloquent\Builder;

/**
 * One optional search criterion for the pipeline listing.
 *
 * Implementations inspect the request criteria and, when their parameter
 * is present, narrow the query. Criteria combine freely (logical AND).
 * Adding a new criterion = one new class + one line in PipelineSearchService.
 */
interface SearchFilter
{
    /**
     * @param  array<string, mixed>  $criteria  validated query parameters
     */
    public function apply(Builder $query, array $criteria): Builder;
}
