<?php

namespace App\Services;

use App\Models\Workspace;
use Illuminate\Http\Request;

class WorkspaceContext
{
    public function current(Request $request): ?Workspace
    {
        $user = $request->user();
        if (! $user) {
            return null;
        }

        $id = $request->session()->get('workspace_id');
        $workspace = $id ? $user->workspaces()->whereKey($id)->first() : null;

        if (! $workspace) {
            $request->session()->forget('workspace_id');
            $workspace = $user->workspaces()->orderBy('workspaces.id')->first();
        }

        if ($workspace) {
            $request->session()->put('workspace_id', $workspace->id);
        }

        return $workspace;
    }

    public function switch(Request $request, int $id): void
    {
        $workspace = $request->user()->workspaces()->whereKey($id)->firstOrFail();
        $request->session()->put('workspace_id', $workspace->id);
    }

    /**
     * @return array{activeWorkspace: array{id: int, name: string, role: string|null, members: int}|null, workspaces: list<array{id: int, name: string}>}
     */
    public function summary(Request $request): array
    {
        $workspace = $this->current($request);

        return [
            'activeWorkspace' => $workspace ? [
                'id' => $workspace->id,
                'name' => $workspace->name,
                'role' => $workspace->roleFor($request->user())?->value,
                'members' => $workspace->members()->count(),
            ] : null,
            'workspaces' => array_values($request->user()->workspaces()
                ->orderBy('workspaces.name')
                ->get(['workspaces.id', 'workspaces.name'])
                ->map(fn (Workspace $item) => ['id' => $item->id, 'name' => $item->name])->values()->all()),
        ];
    }
}
