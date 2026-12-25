<?php

namespace App\Services\Monitoring;

use App\Models\Website;
use App\Models\WebsiteIncident;

class MonitoringState
{
    // Call within a transaction while the website is locked.
    public static function disable(Website $site): void
    {
        $site->monitor()->update(['enabled' => false, 'next_check_at' => null, 'lease_token' => null, 'lease_until' => null]);
        WebsiteIncident::query()->where('workspace_id', $site->workspace_id)->where('website_id', $site->id)->whereNull('closed_at')->update(['closed_at' => now(), 'closure_reason' => 'monitoring_stopped']);
    }
}
