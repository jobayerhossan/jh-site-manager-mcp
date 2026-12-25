import { Head, Link, useForm } from '@inertiajs/react';
import { Activity, ShieldCheck, TriangleAlert } from 'lucide-react';
import { useState } from 'react';
import { MonitorStatus, displayDate } from '@/components/monitoring-status';
import type { Pagination } from '@/types/inventory';
import type { MonitoringWebsite } from '@/types/monitoring';

const btn =
    'inline-flex items-center justify-center rounded-md border px-3 py-2 text-sm font-medium hover:bg-accent disabled:opacity-50';
export default function MonitoringIndex({
    records,
    workspaceId,
    canManage,
    enabledCount,
    openIncidents,
}: {
    records: Pagination<MonitoringWebsite>;
    workspaceId: number;
    canManage: boolean;
    enabledCount: number;
    openIncidents: number;
}) {
    const [selected, setSelected] = useState<MonitoringWebsite | null>(null);
    const form = useForm({
        expected_workspace_id: workspaceId,
        enabled: true,
        authorized: false,
    });
    function select(site: MonitoringWebsite, enabled: boolean) {
        form.clearErrors();
        form.setData({
            expected_workspace_id: workspaceId,
            enabled,
            authorized: false,
        });
        setSelected(site);
    }
    return (
        <>
            <Head title="Uptime Monitoring" />
            <main className="mx-auto w-full max-w-7xl space-y-6 px-4 py-6 md:px-8 md:py-8">
                <header>
                    <h1 className="text-3xl font-semibold tracking-tight">
                        Uptime Monitoring
                    </h1>
                    <p className="mt-1 text-sm text-muted-foreground">
                        Scheduled availability checks for explicitly authorized
                        public websites.
                    </p>
                </header>
                <div className="grid gap-4 sm:grid-cols-3">
                    <div className="rounded-xl border bg-card p-5">
                        <Activity className="size-5 text-primary" />
                        <p className="mt-3 text-sm text-muted-foreground">
                            Enabled monitors
                        </p>
                        <p className="mt-1 text-3xl font-semibold tabular-nums">
                            {enabledCount}
                        </p>
                    </div>
                    <div className="rounded-xl border bg-card p-5">
                        <TriangleAlert className="size-5 text-amber-600" />
                        <p className="mt-3 text-sm text-muted-foreground">
                            Open incidents
                        </p>
                        <p className="mt-1 text-3xl font-semibold tabular-nums">
                            {openIncidents}
                        </p>
                    </div>
                    <div className="rounded-xl border bg-card p-5">
                        <ShieldCheck className="size-5 text-primary" />
                        <p className="mt-3 text-sm text-muted-foreground">
                            Check interval
                        </p>
                        <p className="mt-1 text-xl font-semibold">
                            5 min target
                        </p>
                        <p className="text-xs text-muted-foreground">
                            Subject to cron and batch capacity
                        </p>
                    </div>
                </div>
                {selected && (
                    <section
                        className="rounded-xl border bg-card p-5"
                        aria-label="Monitor authorization"
                    >
                        <h2 className="text-lg font-semibold">
                            {form.data.enabled
                                ? 'Enable monitoring'
                                : 'Disable monitoring'}
                        </h2>
                        <p className="mt-1 text-sm break-all text-muted-foreground">
                            {selected.name} · {selected.url}
                        </p>
                        {form.data.enabled ? (
                            <label className="mt-4 flex items-start gap-3 text-sm">
                                <input
                                    type="checkbox"
                                    className="mt-1 size-4"
                                    checked={form.data.authorized}
                                    onChange={(e) =>
                                        form.setData(
                                            'authorized',
                                            e.target.checked,
                                        )
                                    }
                                />
                                <span>
                                    I own this website or have permission to
                                    perform periodic, lightweight public HTTP(S)
                                    availability checks.
                                </span>
                            </label>
                        ) : (
                            <p className="mt-3 text-sm text-muted-foreground">
                                Future checks stop; prior results and unresolved
                                history remain recorded.
                            </p>
                        )}
                        {Object.values(form.errors).map((error, i) => (
                            <p
                                key={i}
                                className="mt-2 text-sm text-destructive"
                                role="alert"
                            >
                                {error}
                            </p>
                        ))}
                        <div className="mt-4 flex gap-2">
                            <button
                                className="rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground disabled:opacity-40"
                                disabled={
                                    form.processing ||
                                    (form.data.enabled && !form.data.authorized)
                                }
                                onClick={() =>
                                    form.patch(
                                        '/modules/uptime/' + selected.id,
                                        {
                                            preserveScroll: true,
                                            onSuccess: () => setSelected(null),
                                        },
                                    )
                                }
                            >
                                {form.processing
                                    ? 'Saving…'
                                    : form.data.enabled
                                      ? 'Enable checks'
                                      : 'Disable checks'}
                            </button>
                            <button
                                className={btn}
                                onClick={() => setSelected(null)}
                            >
                                Cancel
                            </button>
                        </div>
                    </section>
                )}
                <section className="overflow-hidden rounded-xl border bg-card">
                    {records.data.length ? (
                        <div className="overflow-x-auto">
                            <table className="w-full min-w-[760px] text-left text-sm">
                                <thead className="border-b bg-muted/40 text-xs text-muted-foreground">
                                    <tr>
                                        <th className="p-4 font-medium">
                                            Website
                                        </th>
                                        <th className="p-4 font-medium">
                                            Monitoring
                                        </th>
                                        <th className="p-4 font-medium">
                                            Last observation
                                        </th>
                                        <th className="p-4 font-medium">
                                            Response
                                        </th>
                                        <th className="p-4 font-medium">
                                            TLS expiry
                                        </th>
                                        <th className="p-4 text-right font-medium">
                                            Actions
                                        </th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {records.data.map((site) => {
                                        const check =
                                            site.latest_check?.target_url ===
                                            site.url
                                                ? site.latest_check
                                                : null;
                                        const enabled =
                                            site.monitor?.enabled &&
                                            site.monitor.approved_url ===
                                                site.url &&
                                            site.status === 'active' &&
                                            !site.is_demo;
                                        return (
                                            <tr
                                                key={site.id}
                                                className="border-b last:border-0"
                                            >
                                                <td className="max-w-64 p-4">
                                                    <Link
                                                        className="font-semibold hover:underline"
                                                        href={
                                                            '/modules/uptime/' +
                                                            site.id
                                                        }
                                                    >
                                                        {site.name}
                                                    </Link>
                                                    <p className="mt-1 text-xs break-all text-muted-foreground">
                                                        {site.url}
                                                    </p>
                                                </td>
                                                <td className="p-4 text-sm">
                                                    {site.is_demo
                                                        ? 'Demo — blocked'
                                                        : enabled
                                                          ? 'Enabled'
                                                          : 'Disabled'}
                                                </td>
                                                <td className="p-4">
                                                    {check ? (
                                                        <>
                                                            <MonitorStatus
                                                                outcome={
                                                                    check.outcome
                                                                }
                                                            />
                                                            <p className="mt-1 text-xs text-muted-foreground">
                                                                {displayDate(
                                                                    check.checked_at,
                                                                )}
                                                            </p>
                                                        </>
                                                    ) : (
                                                        <span className="text-muted-foreground">
                                                            Not checked
                                                        </span>
                                                    )}
                                                </td>
                                                <td className="p-4 tabular-nums">
                                                    {check?.response_ms != null
                                                        ? check.response_ms +
                                                          ' ms'
                                                        : '—'}
                                                    <p className="text-xs text-muted-foreground">
                                                        {check?.http_status
                                                            ? 'HTTP ' +
                                                              check.http_status
                                                            : ''}
                                                    </p>
                                                </td>
                                                <td className="p-4 text-xs">
                                                    {displayDate(
                                                        check?.tls_expires_at,
                                                    )}
                                                </td>
                                                <td className="p-4 text-right">
                                                    <div className="flex justify-end gap-2">
                                                        <Link
                                                            className={btn}
                                                            href={
                                                                '/modules/uptime/' +
                                                                site.id
                                                            }
                                                        >
                                                            Details
                                                        </Link>
                                                        {canManage &&
                                                            !site.is_demo &&
                                                            (enabled ||
                                                                site.status ===
                                                                    'active') && (
                                                                <button
                                                                    className={
                                                                        btn
                                                                    }
                                                                    onClick={() =>
                                                                        select(
                                                                            site,
                                                                            !enabled,
                                                                        )
                                                                    }
                                                                >
                                                                    {enabled
                                                                        ? 'Disable'
                                                                        : 'Enable'}
                                                                </button>
                                                            )}
                                                    </div>
                                                </td>
                                            </tr>
                                        );
                                    })}
                                </tbody>
                            </table>
                        </div>
                    ) : (
                        <div className="p-12 text-center">
                            <Activity className="mx-auto size-10 text-muted-foreground" />
                            <h2 className="mt-3 font-semibold">
                                No websites to monitor
                            </h2>
                            <Link
                                href="/modules/websites"
                                className="mt-3 inline-block text-sm text-primary underline"
                            >
                                Manage websites
                            </Link>
                        </div>
                    )}
                    <footer className="flex flex-wrap items-center justify-between gap-3 border-t p-4 text-sm text-muted-foreground">
                        <span>
                            {records.from ?? 0}–{records.to ?? 0} of{' '}
                            {records.total} websites
                        </span>
                        <div className="flex gap-2">
                            {records.prev_page_url && (
                                <Link
                                    className={btn}
                                    href={records.prev_page_url}
                                >
                                    Previous
                                </Link>
                            )}
                            {records.next_page_url && (
                                <Link
                                    className={btn}
                                    href={records.next_page_url}
                                >
                                    Next
                                </Link>
                            )}
                        </div>
                    </footer>
                </section>
                <p className="text-xs text-muted-foreground">
                    An observation is a point-in-time HTTP check, not proof of
                    continuous uptime. Unknown results are separate from
                    confirmed up or down observations. Demo sites are never
                    checked.
                </p>
            </main>
        </>
    );
}
MonitoringIndex.layout = {
    breadcrumbs: [{ title: 'Uptime Monitoring', href: '/modules/uptime' }],
};
