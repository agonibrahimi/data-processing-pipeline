<?php

namespace App\Http\Requests\Pipeline;

use App\Enums\NodeType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SearchPipelinesRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * All criteria are optional and combine freely.
     *
     * "field" is whitelisted so arbitrary columns cannot be probed.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'string'],
            'node_type' => ['sometimes', Rule::enum(NodeType::class)],
            'field' => ['sometimes', 'required_with:value', Rule::in(['name', 'description', 'on_error'])],
            'value' => ['required_with:field', 'string'],
            'per_page' => ['sometimes', 'integer', 'between:1,100'],
        ];
    }
}
