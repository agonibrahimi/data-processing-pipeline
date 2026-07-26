<?php

namespace App\Services\PipelineSearch\Filters;

use App\Services\PipelineSearch\SearchFilter;
use Illuminate\Database\Eloquent\Builder;

/**
 * ?field=...&value=... — search a pipeline attribute by value.
 *
 * Text fields (name, description) match partially; enum-like fields
 * (on_error) match exactly. The allowed fields are whitelisted in the
 * request validation.
 */
class FieldValueFilter implements SearchFilter
{
    private const PARTIAL_MATCH_FIELDS = ['name', 'description'];

    public function apply(Builder $query, array $criteria): Builder
    {
        if (! isset($criteria['field'], $criteria['value'])) {
            return $query;
        }

        $field = $criteria['field'];
        $value = $criteria['value'];

        if (in_array($field, self::PARTIAL_MATCH_FIELDS, true)) {
            return $query->where($field, 'like', '%'.$value.'%');
        }

        return $query->where($field, $value);
    }
}
