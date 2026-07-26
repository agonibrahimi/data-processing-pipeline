<?php

namespace App\Http\Requests\Pipeline;

use App\Enums\AccessLevel;
use App\Enums\ErrorPolicy;
use App\Enums\NodeType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePipelineRequest extends FormRequest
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
     * All fields are optional; when "nodes" is present it replaces
     * the pipeline's entire node list.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'on_error' => ['sometimes', Rule::enum(ErrorPolicy::class)],
            'nodes' => ['sometimes', 'array'],
            'nodes.*.type' => ['required_with:nodes', Rule::enum(NodeType::class)],
            'nodes.*.config' => ['sometimes', 'array'],
            'permissions' => ['sometimes', 'array'],
            'permissions.*.role' => ['present', 'nullable', 'string', 'exists:roles,name'],
            'permissions.*.access' => ['required_with:permissions', Rule::enum(AccessLevel::class)],
        ];
    }
}
