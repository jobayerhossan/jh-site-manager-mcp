<?php

namespace App\Services;

use App\Models\Client;
use App\Models\Website;
use App\Models\Workspace;
use Illuminate\Database\Eloquent\Builder;

class WorkspaceInventory
{
    /** @return Builder<Client> */
    public function clients(Workspace $workspace): Builder
    {
        return Client::query()->where('workspace_id', $workspace->id);
    }

    /** @return Builder<Website> */
    public function websites(Workspace $workspace): Builder
    {
        return Website::query()->where('workspace_id', $workspace->id);
    }

    /** @return array{clients: int, activeClients: int, websites: int, activeWebsites: int, pausedWebsites: int} */
    public function metrics(?Workspace $workspace): array
    {
        if ($workspace === null) {
            return ['clients' => 0, 'activeClients' => 0, 'websites' => 0, 'activeWebsites' => 0, 'pausedWebsites' => 0];
        }

        return [
            'clients' => $this->clients($workspace)->count(),
            'activeClients' => $this->clients($workspace)->where('status', 'active')->count(),
            'websites' => $this->websites($workspace)->count(),
            'activeWebsites' => $this->websites($workspace)->where('status', 'active')->count(),
            'pausedWebsites' => $this->websites($workspace)->where('status', 'paused')->count(),
        ];
    }
}
