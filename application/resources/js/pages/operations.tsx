import { Head, router, useForm, Link } from '@inertiajs/react';
type Site = { id: number; name: string };
type RecordItem = {
    id: number;
    website_id: number;
    title: string;
    status: string;
    notes: string | null;
    due_on: string | null;
    reported_at: string | null;
};
type Item = {
    name: string;
    version: string;
    active: boolean;
    update?: string | null;
};
type Observation = {
    website_id: number;
    synced_at: string | null;
    snapshot: {
        wordpress: string;
        php: string;
        https: boolean;
        core_update?: string | null;
        plugins: Item[];
        themes: Item[];
    } | null;
};
type Report = {
    id: number;
    created_at: string;
    snapshot: Record<string, unknown>;
};
type Page<T> = {
    data: T[];
    links: { url: string | null; label: string; active: boolean }[];
};
const headings: Record<string, string> = {
    tasks: 'Maintenance tasks',
    renewals: 'Renewals',
    backups: 'Reported backups',
    updates: 'WordPress updates',
    security: 'Security observations',
    reports: 'Maintenance reports',
    activity: 'Activity log',
};
export default function Operations({
    kind,
    workspaceId,
    canManage,
    sites,
    records,
    observations,
    reports,
    summary,
    audits,
}: {
    kind: string;
    workspaceId: number;
    canManage: boolean;
    sites: Site[];
    records: Page<RecordItem>;
    observations: Observation[];
    reports: Report[];
    summary: Record<string, unknown> | null;
    audits: Page<{
        id: number;
        action: string;
        created_at: string;
        record_id: number | null;
    }> | null;
}) {
    const form = useForm({
        expected_workspace_id: workspaceId,
        website_id: '',
        title: '',
        notes: '',
        due_on: '',
    });
    const name = (id: number) =>
        sites.find((s) => s.id === id)?.name || 'Website ' + id;
    const editable = ['tasks', 'renewals', 'backups'].includes(kind);
    const field = 'w-full rounded border bg-background p-2';
    return (
        <main className="mx-auto max-w-7xl space-y-6 p-4 md:p-8">
            <Head title={headings[kind]} />
            <h1 className="text-3xl font-semibold">{headings[kind]}</h1>
            {editable && canManage && (
                <form
                    className="grid gap-3 rounded-xl border p-5"
                    onSubmit={(e) => {
                        e.preventDefault();
                        form.post('/modules/' + kind, {
                            onSuccess: () =>
                                form.reset('title', 'notes', 'due_on'),
                        });
                    }}
                >
                    <label>
                        Website
                        <select
                            required
                            className={field}
                            value={form.data.website_id}
                            onChange={(e) =>
                                form.setData('website_id', e.target.value)
                            }
                        >
                            <option value="">Choose website</option>
                            {sites.map((s) => (
                                <option key={s.id} value={s.id}>
                                    {s.name}
                                </option>
                            ))}
                        </select>
                    </label>
                    <label>
                        Title
                        <input
                            required
                            maxLength={160}
                            className={field}
                            value={form.data.title}
                            onChange={(e) =>
                                form.setData('title', e.target.value)
                            }
                        />
                    </label>
                    <label>
                        Notes
                        <textarea
                            className={field}
                            value={form.data.notes}
                            onChange={(e) =>
                                form.setData('notes', e.target.value)
                            }
                        />
                    </label>
                    {kind !== 'backups' && (
                        <label>
                            Due date
                            <input
                                type="date"
                                required={kind === 'renewals'}
                                className={field}
                                value={form.data.due_on}
                                onChange={(e) =>
                                    form.setData('due_on', e.target.value)
                                }
                            />
                        </label>
                    )}
                    {Object.values(form.errors).map((e) => (
                        <p key={e} className="text-sm text-red-600">
                            {e}
                        </p>
                    ))}
                    <button
                        disabled={form.processing}
                        className="rounded bg-primary p-2 text-primary-foreground"
                    >
                        Add record
                    </button>
                </form>
            )}
            {editable && (
                <>
                    <p className="text-sm text-muted-foreground">
                        {kind === 'backups'
                            ? 'Manually reported backups; no restore or verification is performed.'
                            : ''}
                    </p>
                    {records.data.map((r) => (
                        <section
                            key={r.id}
                            className="space-y-2 rounded-xl border p-4"
                        >
                            <h2 className="font-semibold">{r.title}</h2>
                            <p className="text-sm">
                                {name(r.website_id)} · {r.status}
                                {r.due_on ? ' · Due ' + r.due_on : ''}
                            </p>
                            <p className="text-sm whitespace-pre-wrap">
                                {r.notes}
                            </p>
                            {canManage && r.status === 'open' && (
                                <button
                                    className="rounded border p-2"
                                    onClick={() =>
                                        router.patch(
                                            '/modules/' + kind + '/' + r.id,
                                            {
                                                expected_workspace_id:
                                                    workspaceId,
                                            },
                                        )
                                    }
                                >
                                    Mark complete
                                </button>
                            )}
                        </section>
                    ))}
                    {!records.data.length && <p>No records yet.</p>}
                    <div className="flex flex-wrap gap-2">
                        {records.links
                            .filter((l) => l.url && /^\d+$/.test(l.label))
                            .map((l) => (
                                <Link
                                    key={l.label}
                                    href={l.url!}
                                    className="rounded border px-3 py-1"
                                >
                                    {l.label}
                                </Link>
                            ))}
                    </div>
                </>
            )}
            {['updates', 'security'].includes(kind) && (
                <>
                    <p className="text-sm text-muted-foreground">
                        Reported WordPress inventory. Data older than 24 hours
                        is stale. Not a vulnerability scan; unavailable data is
                        unknown.
                    </p>
                    {sites.map((s) => {
                        const o = observations.find(
                            (v) => v.website_id === s.id,
                        );
                        const stale =
                            !o?.synced_at ||
                            Date.now() - new Date(o.synced_at).getTime() >
                                86400000;
                        return (
                            <section
                                key={s.id}
                                className="space-y-2 rounded-xl border p-4"
                            >
                                <h2 className="font-semibold">{s.name}</h2>
                                <p>
                                    {!o?.snapshot
                                        ? 'Unknown — no inventory'
                                        : stale
                                          ? 'Stale inventory'
                                          : 'Reported within 24 hours'}
                                </p>
                                {o?.snapshot &&
                                    (kind === 'updates' ? (
                                        <>
                                            <p>
                                                Core:{' '}
                                                {o.snapshot.core_update ||
                                                    'No update reported'}
                                            </p>
                                            {[
                                                ...o.snapshot.plugins,
                                                ...o.snapshot.themes,
                                            ]
                                                .filter((i) => i.update)
                                                .map((i, n) => (
                                                    <p key={n}>
                                                        {i.name}: {i.version} →{' '}
                                                        {i.update}
                                                    </p>
                                                ))}
                                        </>
                                    ) : (
                                        <>
                                            <p>
                                                WordPress {o.snapshot.wordpress}{' '}
                                                · PHP {o.snapshot.php}
                                            </p>
                                            <p>
                                                HTTPS:{' '}
                                                {o.snapshot.https
                                                    ? 'reported enabled'
                                                    : 'not reported enabled'}
                                            </p>
                                            <p>
                                                Vulnerability and malware
                                                status: unknown.
                                            </p>
                                        </>
                                    ))}
                            </section>
                        );
                    })}
                </>
            )}
            {kind === 'reports' && (
                <>
                    <p>Snapshots preserve observed data and qualifications.</p>
                    {canManage && (
                        <button
                            className="rounded bg-primary p-2 text-primary-foreground"
                            onClick={() =>
                                router.post('/modules/reports', {
                                    expected_workspace_id: workspaceId,
                                })
                            }
                        >
                            Save report snapshot
                        </button>
                    )}
                    <section className="rounded-xl border p-4">
                        <h2 className="font-semibold">Current summary</h2>
                        <pre className="text-sm break-all whitespace-pre-wrap">
                            {JSON.stringify(summary, null, 2)}
                        </pre>
                    </section>
                    {reports.map((r) => (
                        <section className="rounded-xl border p-4" key={r.id}>
                            <h2>
                                Report {r.id} · {r.created_at}
                            </h2>
                            <pre className="text-sm break-all whitespace-pre-wrap">
                                {JSON.stringify(r.snapshot, null, 2)}
                            </pre>
                            <button
                                className="rounded border p-2"
                                onClick={() => {
                                    window.location.href =
                                        '/modules/reports/' + r.id + '/pdf';
                                }}
                            >
                                Download PDF
                            </button>
                        </section>
                    ))}
                </>
            )}
            {kind === 'activity' && (
                <>
                    {audits?.data.map((a) => (
                        <p key={a.id} className="rounded border p-3">
                            {a.created_at} · {a.action} · {a.record_id ?? '—'}
                        </p>
                    ))}
                    {!audits?.data.length && <p>No activity records yet.</p>}
                    <div className="flex gap-2">
                        {audits?.links
                            .filter((l) => l.url && /^\d+$/.test(l.label))
                            .map((l) => (
                                <Link key={l.label} href={l.url!}>
                                    {l.label}
                                </Link>
                            ))}
                    </div>
                </>
            )}
        </main>
    );
}
