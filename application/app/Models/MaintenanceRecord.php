<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $workspace_id
 * @property int $website_id
 * @property string $kind
 * @property string $title
 * @property string $status
 */
class MaintenanceRecord extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['due_on' => 'date:Y-m-d', 'reported_at' => 'datetime'];
    }
}
