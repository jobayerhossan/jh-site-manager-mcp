import { Head, Link } from '@inertiajs/react';
import {
    Activity,
    ArrowRight,
    Building2,
    Globe,
    ShieldCheck,
    Users,
    Wrench,
} from 'lucide-react';
import type { WorkspaceSummary } from '@/types/workspace';

export default function Dashboard({
    activeWorkspace: workspace,
    metrics,
}: WorkspaceSummary & {
    metrics: {
        clients: number;
        activeClients: number;
        websites: number;
        activeWebsites: number;
        pausedWebsites: number;
    };
}) {
    return (
        <>
            <Head title="Overview" />
            <main className="mx-auto flex w-full max-w-7xl flex-col gap-6 px-4 py-6 md:px-8 md:py-8">
                <div>
                    <h1 className="text-3xl font-semibold tracking-tight">
                        Overview
                    </h1>
                    <p className="mt-1 text-sm text-muted-foreground">
                        Manage your websites, clients and maintenance from one
                        workspace.
                    </p>
                </div>
                {workspace ? (
                    <>
                        <section className="overflow-hidden rounded-xl border border-emerald-800 bg-[#064e3b] p-5 text-white md:p-7">
                            <div className="flex items-start justify-between gap-4">
                                <div>
                                    <p className="flex items-center gap-2 text-sm font-medium text-emerald-200">
                                        <Building2 className="size-4" /> Active
                                        workspace
                                    </p>
                                    <h2 className="mt-3 text-2xl font-semibold break-words">
                                        {workspace.name}
                                    </h2>
                                    <p className="mt-2 text-sm text-emerald-100">
                                        Your workspace is ready for website
                                        management.
                                    </p>
                                </div>
                                <ShieldCheck
                                    className="hidden size-16 shrink-0 text-emerald-300/80 sm:block"
                                    strokeWidth={1.2}
                                />
                            </div>
                        </section>
                        <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                            <Link
                                href="/modules/clients"
                                className="rounded-xl border bg-card p-5 hover:border-primary"
                            >
                                <div className="flex items-center gap-2 text-sm text-muted-foreground">
                                    <Users className="size-4 text-primary" />{' '}
                                    Active clients
                                </div>
                                <p className="mt-4 text-3xl font-semibold tabular-nums">
                                    {metrics.activeClients}
                                </p>
                                <p className="text-xs text-muted-foreground">
                                    {metrics.clients} total records
                                </p>
                            </Link>
                            <Link
                                href="/modules/websites"
                                className="rounded-xl border bg-card p-5 hover:border-primary"
                            >
                                <div className="flex items-center gap-2 text-sm text-muted-foreground">
                                    <Globe className="size-4 text-primary" />{' '}
                                    Active websites
                                </div>
                                <p className="mt-4 text-3xl font-semibold tabular-nums">
                                    {metrics.activeWebsites}
                                </p>
                                <p className="text-xs text-muted-foreground">
                                    {metrics.pausedWebsites} paused ·{' '}
                                    {metrics.websites} total
                                </p>
                            </Link>
                            <div className="rounded-xl border bg-card p-5">
                                <div className="flex items-center gap-2 text-sm text-muted-foreground">
                                    <Users className="size-4 text-primary" />{' '}
                                    Workspace members
                                </div>
                                <p className="mt-4 text-3xl font-semibold tabular-nums">
                                    {workspace.members}
                                </p>
                            </div>
                            <div className="rounded-xl border bg-card p-5">
                                <div className="flex items-center gap-2 text-sm text-muted-foreground">
                                    <ShieldCheck className="size-4 text-primary" />{' '}
                                    Your role
                                </div>
                                <p className="mt-4 text-2xl font-semibold capitalize">
                                    {workspace.role}
                                </p>
                            </div>
                        </div>
                        <section className="rounded-xl border bg-card p-5 md:p-6">
                            <h2 className="text-lg font-semibold">
                                Website management
                            </h2>
                            <p className="mt-1 text-sm text-muted-foreground">
                                Manage your inventory and authorize website
                                monitoring.
                            </p>
                            <div className="mt-5 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                                {[
                                    {
                                        title: 'Websites',
                                        text: 'Manage your website inventory',
                                        icon: Globe,
                                        href: '/modules/websites',
                                    },
                                    {
                                        title: 'Clients',
                                        text: 'Organize client relationships',
                                        icon: Users,
                                        href: '/modules/clients',
                                    },
                                    {
                                        title: 'Monitoring',
                                        text: 'Review uptime and incidents',
                                        icon: Activity,
                                        href: '/modules/uptime',
                                    },
                                    {
                                        title: 'Maintenance',
                                        text: 'Plan and track work',
                                        icon: Wrench,
                                        href: '/modules/tasks',
                                    },
                                ].map((item) => (
                                    <Link
                                        key={item.href}
                                        href={item.href}
                                        className="group flex flex-col gap-3 rounded-lg border p-4 hover:border-primary"
                                    >
                                        <item.icon className="size-5 text-primary" />
                                        <div>
                                            <p className="font-medium">
                                                {item.title}
                                            </p>
                                            <p className="mt-1 text-sm text-muted-foreground">
                                                {item.text}
                                            </p>
                                        </div>
                                        <ArrowRight className="size-4 text-muted-foreground group-hover:text-primary" />
                                    </Link>
                                ))}
                            </div>
                        </section>
                    </>
                ) : (
                    <section className="rounded-xl border bg-card p-8 text-center">
                        <Building2 className="mx-auto size-10 text-muted-foreground" />
                        <h2 className="mt-4 text-xl font-semibold">
                            No workspace assigned
                        </h2>
                        <p className="mt-2 text-sm text-muted-foreground">
                            Ask your administrator to assign you to a workspace.
                        </p>
                    </section>
                )}
            </main>
        </>
    );
}
Dashboard.layout = { breadcrumbs: [{ title: 'Overview', href: '/dashboard' }] };
