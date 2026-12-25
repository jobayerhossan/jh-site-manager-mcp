<?php

namespace App\Models;

use App\Enums\WorkspaceRole;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * @property int $id
 * @property string $name
 */
class Workspace extends Model
{
    protected $fillable = ['name'];

    /** @return BelongsToMany<User, $this> */
    public function members(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'workspace_members')->withPivot('role')->withTimestamps();
    }

    public function roleFor(User $user): ?WorkspaceRole
    {
        $role = $this->members()->whereKey($user->id)->first()?->pivot?->getAttribute('role');

        return is_string($role) ? WorkspaceRole::tryFrom($role) : null;
    }
}
