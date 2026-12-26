<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $ai_grant_id
 * @property int $maintenance_record_id
 * @property int $approved_by
 * @property string $operation
 * @property string $arguments_hash
 * @property Carbon $expires_at
 * @property Carbon|null $consumed_at
 */
class AiApproval extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['expires_at' => 'datetime', 'consumed_at' => 'datetime'];
    }
}
