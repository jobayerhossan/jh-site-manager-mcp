<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $workspace_id
 * @property int|null $client_id
 * @property string $name
 * @property string $url
 * @property string $platform
 * @property string $status
 * @property bool $is_demo
 */
class Website extends Model
{
    protected $fillable = ['workspace_id', 'client_id', 'name', 'url', 'platform', 'status', 'is_demo'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['is_demo' => 'boolean'];
    }

    /** @return BelongsTo<Client, $this> */
    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }
}
