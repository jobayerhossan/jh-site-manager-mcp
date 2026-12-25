<?php

namespace App\Services\Monitoring;

use App\Models\Website;
use App\Models\WebsiteCheck;
use App\Models\WebsiteIncident;
use App\Models\WebsiteMonitor;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

class MonitorScheduler
{
    public function __construct(private WebsiteProbe $probe) {}

    private function eligible(WebsiteMonitor $monitor, ?Website $website): bool
    {
        return $website !== null && $monitor->enabled && $website->workspace_id === $monitor->workspace_id &&
            ! $website->is_demo && $website->status === 'active' && hash_equals($monitor->approved_url, $website->url);
    }

    public function claim(): ?WebsiteMonitor
    {
        return DB::transaction(function () {
            $now = now();
            $monitor = WebsiteMonitor::query()->where('enabled', true)->where('next_check_at', '<=', $now)
                ->where(fn ($query) => $query->whereNull('lease_until')->orWhere('lease_until', '<=', $now))
                ->whereHas('website', fn ($query) => $query->where('status', 'active')->where('is_demo', false)->whereColumn('websites.url', 'website_monitors.approved_url'))
                ->orderBy('next_check_at')->orderBy('id')->lockForUpdate()->first();
            if ($monitor === null) {
                return null;
            }
            $monitor->update(['lease_token' => Str::random(48), 'lease_until' => $now->copy()->addSeconds(90)]);

            return $monitor;
        }, 3);
    }

    public function runOne(): bool
    {
        $claim = $this->claim();
        if ($claim === null) {
            return false;
        }
        $monitor = WebsiteMonitor::find($claim->id);
        if ($monitor === null || $monitor->lease_token !== $claim->lease_token || ! $this->eligible($monitor, $monitor->website) || $monitor->lease_until === null || $monitor->lease_until->isPast()) {
            return true;
        }
        try {
            $result = $this->probe->check($monitor->approved_url);
        } catch (Throwable) {
            // Do not store exception messages or potentially sensitive remote response contents.
            $result = new ProbeResult('unknown', reason: 'probe_error');
        }
        $this->record($claim, $result);

        return true;
    }

    public function record(WebsiteMonitor $claim, ProbeResult $result): bool
    {
        return DB::transaction(function () use ($claim, $result) {
            $monitor = WebsiteMonitor::query()->lockForUpdate()->find($claim->id);
            if ($monitor === null || $monitor->lease_token === null || $monitor->lease_token !== $claim->lease_token || $monitor->lease_until === null || $monitor->lease_until->isPast() || ! $this->eligible($monitor, $monitor->website)) {
                return false;
            }
            $now = now();
            WebsiteCheck::create([
                'workspace_id' => $monitor->workspace_id,
                'website_id' => $monitor->website_id,
                'target_url' => $monitor->approved_url,
                'checked_at' => $now,
                'outcome' => $result->outcome,
                'http_status' => $result->httpStatus,
                'response_ms' => $result->responseMs,
                'tls_expires_at' => $result->tlsExpiresAt,
                'reason' => $result->reason,
            ]);
            $incident = WebsiteIncident::query()->where('workspace_id', $monitor->workspace_id)->where('website_id', $monitor->website_id)->whereNull('closed_at')->where('target_url', $monitor->approved_url)->lockForUpdate()->first();
            if ($result->outcome === 'down' && $incident === null) {
                WebsiteIncident::create(['workspace_id' => $monitor->workspace_id, 'website_id' => $monitor->website_id, 'target_url' => $monitor->approved_url, 'started_at' => $now, 'reason' => $result->reason]);
            } elseif ($result->outcome === 'up' && $incident !== null) {
                $incident->update(['resolved_at' => $now, 'closed_at' => $now, 'closure_reason' => 'recovered']);
            }
            $monitor->update(['next_check_at' => $now->copy()->addMinutes(5), 'lease_token' => null, 'lease_until' => null]);

            return true;
        }, 3);
    }

    public function prune(): void
    {
        $checks = WebsiteCheck::query()->where('checked_at', '<', now()->subDays(90))->orderBy('id')->limit(250)->pluck('id');
        WebsiteCheck::query()->whereIn('id', $checks)->delete();
        $resolved = WebsiteIncident::query()->whereNotNull('closed_at')->where('closed_at', '<', now()->subDays(180))->orderBy('id')->limit(250)->pluck('id');
        WebsiteIncident::query()->whereIn('id', $resolved)->delete();
    }
}
