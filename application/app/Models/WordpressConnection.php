<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $workspace_id
 * @property int $website_id
 * @property string $approved_url
 * @property string|null $pair_hash
 * @property Carbon|null $pair_expires_at
 * @property string|null $token_hash
 * @property Carbon|null $token_expires_at
 * @property int $sequence
 * @property array<string,mixed>|null $snapshot
 * @property Carbon|null $synced_at
 */
class WordpressConnection extends Model
{
    protected $guarded = ['id'];

    protected $hidden = ['pair_hash', 'token_hash'];

    protected function casts(): array
    {
        return ['pair_expires_at' => 'datetime', 'token_expires_at' => 'datetime', 'synced_at' => 'datetime', 'sequence' => 'integer', 'snapshot' => 'array'];
    }
}
