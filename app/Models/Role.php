<?php

namespace App\Models;

use Database\Factories\RoleFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

#[Fillable(['name'])]
class Role extends Model
{
    /** @use HasFactory<RoleFactory> */
    use HasFactory;

    /**
     * Roles seeded by the application. They back pipeline permission rules
     * and user assignments, so they cannot be renamed or deleted via the API.
     *
     * @var list<string>
     */
    public const BUILT_IN = ['Admin', 'Editor', 'Basic'];

    /**
     * The users that have this role.
     */
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class);
    }

    /**
     * Whether this is a built-in role that is protected from rename/delete.
     */
    public function isBuiltIn(): bool
    {
        return in_array($this->name, self::BUILT_IN, true);
    }
}
