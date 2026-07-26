<?php

namespace App\Http\Requests\Pipeline;

use App\Enums\AccessLevel;
use App\Enums\ErrorPolicy;
use App\Enums\NodeType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePipelineRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * Nodes are given as an ordered array; their position defines execution order.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'on_error' => ['sometimes', Rule::enum(ErrorPolicy::class)],
            'nodes' => ['present', 'array'],
            'nodes.*.type' => ['required', Rule::enum(NodeType::class)],
            'nodes.*.config' => ['sometimes', 'array'],
            'permissions' => ['sometimes', 'array'],
            'permissions.*.role' => ['present', 'nullable', 'string', 'exists:roles,name'],
            'permissions.*.access' => ['required', Rule::enum(AccessLevel::class)],
        ];
    }
}
