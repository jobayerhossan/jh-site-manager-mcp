<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $target_url
 * @property Carbon|null $closed_at
 * @property Carbon $started_at
 * @property Carbon|null $resolved_at
 * @property string|null $reason
 */
class WebsiteIncident extends Model
{
    public $timestamps = false;

    protected $fillable = ['workspace_id', 'website_id', 'target_url', 'started_at', 'resolved_at', 'closed_at', 'closure_reason', 'reason'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['started_at' => 'datetime', 'resolved_at' => 'datetime', 'closed_at' => 'datetime'];
    }
}
