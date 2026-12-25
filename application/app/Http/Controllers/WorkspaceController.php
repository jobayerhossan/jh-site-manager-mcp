<?php

namespace App\Http\Controllers;

use App\Services\WorkspaceContext;
use App\Services\WorkspaceInventory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class WorkspaceController extends Controller
{
    public function dashboard(Request $request, WorkspaceContext $context, WorkspaceInventory $inventory): Response
    {
        return Inertia::render('dashboard', [...$context->summary($request), 'metrics' => $inventory->metrics($context->current($request))]);
    }

    public function switch(Request $request, WorkspaceContext $context): RedirectResponse
    {
        $data = $request->validate(['workspace_id' => 'required|integer|min:1']);
        $context->switch($request, (int) $data['workspace_id']);

        return to_route('dashboard');
    }

    public function module(Request $request, WorkspaceContext $context, string $module): Response
    {
        $modules = config('site-manager.modules');
        abort_unless(array_key_exists($module, $modules), 404);
        abort_unless($context->current($request) !== null, 403);

        return Inertia::render('module', [
            ...$context->summary($request),
            'module' => ['key' => $module, 'title' => $modules[$module]],
        ]);
    }
}
