<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\Website;
use App\Models\WordpressConnection;
use App\Models\Workspace;
use App\Services\Monitoring\MonitoringState;
use App\Services\WorkspaceContext;
use App\Services\WorkspaceInventory;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class InventoryController extends Controller
{
    public function __construct(private WorkspaceContext $context, private WorkspaceInventory $inventory) {}

    private function workspace(Request $request, bool $write = false): Workspace
    {
        $workspace = $this->context->current($request);
        abort_if($workspace === null, 403);
        Gate::authorize($write ? 'manage' : 'view', $workspace);

        if ($write) {
            $data = $request->validate(['expected_workspace_id' => 'required|integer|min:1']);
            abort_unless((int) $data['expected_workspace_id'] === $workspace->id, 409, 'Workspace changed. Reload the page before saving.');
        }

        return $workspace;
    }

    public function clients(Request $request): Response
    {
        $workspace = $this->workspace($request);
        $filters = $request->validate(['q' => 'nullable|string|max:160', 'status' => ['nullable', Rule::in(['active', 'inactive', 'archived'])]]);
        $query = $this->inventory->clients($workspace);
        if (! empty($filters['q'])) {
            $q = '%'.$filters['q'].'%';
            $query->where(fn ($sub) => $sub->where('name', 'like', $q)->orWhere('contact_name', 'like', $q)->orWhere('email', 'like', $q));
        }
        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        return Inertia::render('clients', [
            'records' => $query->withCount('websites')->orderBy('name')->orderBy('id')->paginate(15)->withQueryString(),
            'filters' => $filters,
            'workspaceId' => $workspace->id,
            'canManage' => Gate::allows('manage', $workspace),
        ]);
    }

    /** @return array<string, mixed> */
    private function clientData(Request $request): array
    {
        return $request->validate([
            'name' => 'required|string|max:160',
            'contact_name' => 'nullable|string|max:160',
            'email' => 'nullable|email|max:254',
            'phone' => 'nullable|string|max:60',
            'status' => ['required', Rule::in(['active', 'inactive', 'archived'])],
            'notes' => 'nullable|string|max:4000',
        ]);
    }

    public function storeClient(Request $request): RedirectResponse
    {
        $workspace = $this->workspace($request, true);
        Client::create([...$this->clientData($request), 'workspace_id' => $workspace->id]);

        return to_route('inventory.clients');
    }

    public function updateClient(Request $request, int $client): RedirectResponse
    {
        $workspace = $this->workspace($request, true);
        $record = $this->inventory->clients($workspace)->findOrFail($client);
        $record->update($this->clientData($request));

        return to_route('inventory.clients');
    }

    public function websites(Request $request): Response
    {
        $workspace = $this->workspace($request);
        $filters = $request->validate(['q' => 'nullable|string|max:160', 'status' => ['nullable', Rule::in(['active', 'paused', 'archived'])], 'client_id' => 'nullable|integer|min:1']);
        $query = $this->inventory->websites($workspace);
        if (! empty($filters['q'])) {
            $q = '%'.$filters['q'].'%';
            $query->where(fn ($sub) => $sub->where('name', 'like', $q)->orWhere('url', 'like', $q));
        }
        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }
        if (! empty($filters['client_id'])) {
            $query->where('client_id', $filters['client_id']);
        }

        return Inertia::render('websites', [
            'records' => $query->with('client:id,name')->orderBy('name')->orderBy('id')->paginate(15)->withQueryString(),
            'clients' => $this->inventory->clients($workspace)->orderBy('name')->get(['id', 'name', 'status']),
            'filters' => $filters,
            'workspaceId' => $workspace->id,
            'canManage' => Gate::allows('manage', $workspace),
        ]);
    }

    /** @return array<string, mixed> */
    private function websiteData(Request $request, Workspace $workspace, ?Website $website = null): array
    {
        $request->validate(['url' => 'required|string|max:512|url:http,https']);
        $parts = parse_url((string) $request->input('url'));
        if ($parts === false || ! isset($parts['scheme'], $parts['host']) || isset($parts['user']) || isset($parts['pass']) || isset($parts['query']) || isset($parts['fragment']) || (isset($parts['port']) && ! in_array($parts['port'], [80, 443], true))) {
            throw ValidationException::withMessages(['url' => 'Enter an HTTP or HTTPS website base URL without credentials, query, fragment, or a nonstandard port.']);
        }
        $scheme = strtolower($parts['scheme']);
        $host = strtolower($parts['host']);
        $port = isset($parts['port']) && $parts['port'] !== ($scheme === 'https' ? 443 : 80) ? ':'.$parts['port'] : '';
        $path = rtrim($parts['path'] ?? '', '/');
        $request->merge(['url' => $scheme.'://'.$host.$port.$path]);
        $unique = Rule::unique('websites', 'url')->where('workspace_id', $workspace->id);
        if ($website !== null) {
            $unique->ignore($website->id);
        }

        return $request->validate([
            'name' => 'required|string|max:160',
            'url' => ['required', 'string', 'max:512', $unique],
            'client_id' => ['nullable', 'integer', Rule::exists('clients', 'id')->where('workspace_id', $workspace->id)],
            'platform' => ['required', Rule::in(['wordpress', 'woocommerce', 'other'])],
            'status' => ['required', Rule::in(['active', 'paused', 'archived'])],
        ]);
    }

    public function storeWebsite(Request $request): RedirectResponse
    {
        $workspace = $this->workspace($request, true);
        $data = $this->websiteData($request, $workspace);
        try {
            Website::create([...$data, 'workspace_id' => $workspace->id]);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['url' => 'This website already exists in your workspace.']);
        }

        return to_route('inventory.websites');
    }

    public function updateWebsite(Request $request, int $website): RedirectResponse
    {
        $workspace = $this->workspace($request, true);
        $record = $this->inventory->websites($workspace)->findOrFail($website);
        $data = $this->websiteData($request, $workspace, $record);
        try {
            DB::transaction(function () use ($workspace, $record, $data) {
                $site = $this->inventory->websites($workspace)->lockForUpdate()->findOrFail($record->id);
                if ($site->url !== $data['url'] || $data['status'] !== 'active' || $site->platform !== $data['platform']) {
                    MonitoringState::disable($site);
                    WordpressConnection::query()->where('website_id', $site->id)->delete();
                }
                $site->update($data);
            }, 3);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['url' => 'This website already exists in your workspace.']);
        }

        return to_route('inventory.websites');
    }
}
