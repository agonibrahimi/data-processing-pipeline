<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Models\PipelinePermission
 */
class PipelinePermissionResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * A null role means the access applies to every role.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'role' => $this->role?->name,
            'access' => $this->access,
        ];
    }
}
