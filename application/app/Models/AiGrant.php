<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $workspace_id
 * @property int $website_id
 * @property int $user_id
 * @property bool $can_write
 * @property string|null $resource
 * @property string|null $oauth_client_id
 * @property Carbon $expires_at
 * @property Carbon|null $revoked_at
 */
class AiGrant extends Model
{
    protected $guarded = ['id'];

    protected $hidden = ['token_hash'];

    protected function casts(): array
    {
        return ['expires_at' => 'datetime', 'revoked_at' => 'datetime', 'can_write' => 'boolean'];
    }
}
