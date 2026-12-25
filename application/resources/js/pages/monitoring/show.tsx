import { Head, Link } from '@inertiajs/react';
import { ArrowLeft } from 'lucide-react';
import {
    MonitorStatus,
    displayDate,
    checkReason,
} from '@/components/monitoring-status';
import type { Check, Incident, MonitoringWebsite } from '@/types/monitoring';
import type { Pagination } from '@/types/inventory';

export default function MonitoringShow({
    website,
    checks,
    incidents,
    summary,
}: {
    website: MonitoringWebsite;
    checks: Pagination<Check>;
    incidents: Incident[];
    summary: {
        up: number;
        down: number;
        unknown: number;
        availability: number | null;
    };
}) {
    const btn =
        'inline-flex items-center gap-2 rounded-md border px-3 py-2 text-sm font-medium hover:bg-accent';
    return (
        <>
            <Head title={website.name + ' monitoring'} />
            <main className="mx-auto w-full max-w-7xl space-y-6 px-4 py-6 md:px-8 md:py-8">
                <Link
                    href="/modules/uptime"
                    className="inline-flex items-center gap-2 text-sm text-muted-foreground hover:text-foreground"
                >
                    <ArrowLeft className="size-4" /> All monitors
                </Link>
                <header>
                    <h1 className="text-3xl font-semibold tracking-tight break-words">
                        {website.name}
                    </h1>
                    <p className="mt-1 text-sm break-all text-muted-foreground">
                        {website.url}
                    </p>
                </header>
                <section className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <div className="rounded-xl border bg-card p-5">
                        <p className="text-sm text-muted-foreground">
                            Observed availability
                        </p>
                        <p className="mt-2 text-3xl font-semibold">
                            {summary.availability === null
                                ? '—'
                                : summary.availability + '%'}
                        </p>
                        <p className="mt-1 text-xs text-muted-foreground">
                            Current URL · last 30 days
                        </p>
                    </div>
                    {[
                        ['Up', summary.up],
                        ['Down', summary.down],
                        ['Unknown', summary.unknown],
                    ].map(([label, count]) => (
                        <div
                            key={label}
                            className="rounded-xl border bg-card p-5"
                        >
                            <p className="text-sm text-muted-foreground">
                                {label} checks
                            </p>
                            <p className="mt-2 text-3xl font-semibold tabular-nums">
                                {count}
                            </p>
                        </div>
                    ))}
                </section>
                <p className="text-xs text-muted-foreground">
                    Availability = up checks ÷ (up + down checks). Unknown
                    checks are excluded and displayed separately; no continuous
                    uptime claim.
                </p>
                <section className="overflow-hidden rounded-xl border bg-card">
                    <h2 className="border-b p-4 text-lg font-semibold">
                        Recent observations
                    </h2>
                    {checks.data.length ? (
                        <div className="overflow-x-auto">
                            <table className="w-full min-w-[720px] text-left text-sm">
                                <thead className="bg-muted/40 text-xs text-muted-foreground">
                                    <tr>
                                        {[
                                            'Checked',
                                            'Outcome',
                                            'HTTP',
                                            'Response',
                                            'TLS expiry',
                                            'Reason',
                                        ].map((label) => (
                                            <th
                                                key={label}
                                                className="p-4 font-medium"
                                            >
                                                {label}
                                            </th>
                                        ))}
                                    </tr>
                                </thead>
                                <tbody>
                                    {checks.data.map((check) => (
                                        <tr key={check.id} className="border-t">
                                            <td className="p-4 text-xs">
                                                {displayDate(check.checked_at)}
                                                {check.target_url !==
                                                    website.url && (
                                                    <p className="max-w-40 break-all text-muted-foreground">
                                                        {check.target_url}
                                                    </p>
                                                )}
                                            </td>
                                            <td className="p-4">
                                                <MonitorStatus
                                                    outcome={check.outcome}
                                                />
                                            </td>
                                            <td className="p-4">
                                                {check.http_status ?? '—'}
                                            </td>
                                            <td className="p-4">
                                                {check.response_ms === null
                                                    ? '—'
                                                    : check.response_ms + ' ms'}
                                            </td>
                                            <td className="p-4 text-xs">
                                                {displayDate(
                                                    check.tls_expires_at,
                                                )}
                                            </td>
                                            <td className="p-4 text-xs capitalize">
                                                {checkReason(check)}
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    ) : (
                        <p className="p-6 text-sm text-muted-foreground">
                            No observations recorded yet.
                        </p>
                    )}
                    <footer className="flex justify-end gap-2 border-t p-4">
                        {checks.prev_page_url && (
                            <Link className={btn} href={checks.prev_page_url}>
                                Previous
                            </Link>
                        )}
                        {checks.next_page_url && (
                            <Link className={btn} href={checks.next_page_url}>
                                Next
                            </Link>
                        )}
                    </footer>
                </section>
                <section className="rounded-xl border bg-card">
                    <h2 className="border-b p-4 text-lg font-semibold">
                        Recent incidents
                    </h2>
                    {incidents.length ? (
                        <ul className="divide-y">
                            {incidents.map((i) => (
                                <li
                                    className="flex flex-wrap justify-between gap-3 p-4"
                                    key={i.id}
                                >
                                    <div>
                                        <p className="font-medium">
                                            {i.resolved_at
                                                ? 'Recovered'
                                                : i.closed_at
                                                  ? 'Monitoring stopped — recovery unconfirmed'
                                                  : 'Open incident'}
                                        </p>
                                        <p className="mt-1 text-xs break-all text-muted-foreground">
                                            {i.target_url}
                                        </p>
                                        <p className="mt-1 text-xs text-muted-foreground">
                                            Detected {displayDate(i.started_at)}
                                            {i.closed_at
                                                ? ' · Closed ' +
                                                  displayDate(i.closed_at)
                                                : ''}
                                        </p>
                                    </div>
                                    <span className="text-xs text-muted-foreground capitalize">
                                        {i.reason?.replaceAll('_', ' ') ??
                                            'Unknown'}
                                    </span>
                                </li>
                            ))}
                        </ul>
                    ) : (
                        <p className="p-6 text-sm text-muted-foreground">
                            No incidents recorded.
                        </p>
                    )}
                </section>
            </main>
        </>
    );
}
MonitoringShow.layout = {
    breadcrumbs: [{ title: 'Uptime Monitoring', href: '/modules/uptime' }],
};
