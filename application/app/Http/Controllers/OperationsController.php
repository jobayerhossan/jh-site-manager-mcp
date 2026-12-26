<?php

namespace App\Http\Controllers;

use App\Models\MaintenanceRecord;
use App\Models\MaintenanceReport;
use App\Models\Website;
use App\Models\WordpressConnection;
use App\Models\Workspace;
use App\Models\WorkspaceAudit;
use App\Services\Operations;
use App\Services\WorkspaceContext;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class OperationsController extends Controller
{
    private function workspace(Request $r, WorkspaceContext $context, bool $write = false): Workspace
    {
        $w = $context->current($r);
        abort_if($w === null, 403);
        Gate::authorize($write ? 'manage' : 'view', $w);
        if ($write) {
            $d = $r->validate(['expected_workspace_id' => 'required|integer']);
            abort_unless((int) $d['expected_workspace_id'] === $w->id, 409);
        }

        return $w;
    }

    public function index(Request $r, WorkspaceContext $context, Operations $operations, string $kind): Response
    {
        $w = $this->workspace($r, $context);

        return Inertia::render('operations', ['kind' => $kind, 'workspaceId' => $w->id, 'canManage' => Gate::allows('manage', $w), 'sites' => Website::query()->where('workspace_id', $w->id)->orderBy('name')->get(['id', 'name']), 'records' => MaintenanceRecord::query()->where('workspace_id', $w->id)->where('kind', $kind)->latest()->paginate(20), 'observations' => in_array($kind, ['updates', 'security'], true) ? WordpressConnection::query()->where('workspace_id', $w->id)->get(['website_id', 'snapshot', 'synced_at']) : [], 'reports' => $kind === 'reports' ? MaintenanceReport::query()->where('workspace_id', $w->id)->latest()->limit(20)->get() : [], 'summary' => $kind === 'reports' ? $operations->snapshot($w->id) : null, 'audits' => $kind === 'activity' ? WorkspaceAudit::query()->where('workspace_id', $w->id)->latest('created_at')->paginate(30) : null]);
    }

    public function create(Request $r, WorkspaceContext $context, Operations $operations, string $kind): RedirectResponse
    {
        $w = $this->workspace($r, $context, true);
        if ($kind === 'reports') {
            $operations->report($w->id, $r->user()->id);
        } else {
            abort_unless(in_array($kind, ['tasks', 'renewals', 'backups'], true), 404);
            $d = $r->validate(['website_id' => 'required|integer', 'title' => 'required|string|max:160', 'notes' => 'nullable|string|max:2000', 'due_on' => ($kind === 'renewals' ? 'required' : 'nullable').'|date_format:Y-m-d']);
            $operations->create($w->id, $r->user()->id, $kind, $d);
        }

        return redirect('/modules/'.$kind);
    }

    public function complete(Request $r, WorkspaceContext $context, string $kind, int $record): RedirectResponse
    {
        $w = $this->workspace($r, $context, true);
        abort_unless(in_array($kind, ['tasks', 'renewals'], true), 404);
        DB::transaction(function () use ($r, $w, $kind, $record) {
            $item = MaintenanceRecord::query()->where('workspace_id', $w->id)->where('kind', $kind)->lockForUpdate()->findOrFail($record);
            if ($item->status === 'open') {
                $item->update(['status' => 'completed']);
                WorkspaceAudit::record($w->id, $r->user()->id, 'maintenance.'.$kind.'.complete', $item->id);
            }
        }, 3);

        return redirect('/modules/'.$kind);
    }

    public function pdf(Request $r, WorkspaceContext $context, int $report): \Illuminate\Http\Response
    {
        $w = $this->workspace($r, $context);
        $record = MaintenanceReport::query()->where('workspace_id', $w->id)->findOrFail($report);
        $options = new Options;
        $options->setIsRemoteEnabled(false);
        $options->setIsPhpEnabled(false);
        $options->setIsJavascriptEnabled(false);
        $pdf = new Dompdf($options);
        $pdf->loadHtml(view('maintenance-report', ['record' => $record, 'workspace' => $w])->render());
        $pdf->setPaper('A4');
        $pdf->render();

        return response($pdf->output(), 200, ['Content-Type' => 'application/pdf', 'Content-Disposition' => 'attachment; filename="maintenance-report-'.$report.'.pdf"', 'Cache-Control' => 'private, no-store']);
    }
}
