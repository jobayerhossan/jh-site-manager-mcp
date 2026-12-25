<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $target_url
 * @property string $outcome
 * @property Carbon $checked_at
 * @property int|null $http_status
 * @property int|null $response_ms
 * @property Carbon|null $tls_expires_at
 * @property string|null $reason
 */
class WebsiteCheck extends Model
{
    public $timestamps = false;

    protected $fillable = ['workspace_id', 'website_id', 'target_url', 'checked_at', 'outcome', 'http_status', 'response_ms', 'tls_expires_at', 'reason'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['checked_at' => 'datetime', 'tls_expires_at' => 'datetime'];
    }
}
