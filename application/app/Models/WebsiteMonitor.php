<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $workspace_id
 * @property int $website_id
 * @property bool $enabled
 * @property string $approved_url
 * @property int|null $approved_by
 * @property Carbon|null $approved_at
 * @property Carbon|null $next_check_at
 * @property string|null $lease_token
 * @property Carbon|null $lease_until
 */
class WebsiteMonitor extends Model
{
    protected $fillable = ['workspace_id', 'website_id', 'enabled', 'approved_url', 'approved_by', 'approved_at', 'next_check_at', 'lease_token', 'lease_until'];

    protected $hidden = ['lease_token', 'lease_until', 'approved_by'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['enabled' => 'boolean', 'approved_at' => 'datetime', 'next_check_at' => 'datetime', 'lease_until' => 'datetime'];
    }

    /** @return BelongsTo<Website, $this> */
    public function website(): BelongsTo
    {
        return $this->belongsTo(Website::class);
    }
}
