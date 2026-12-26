import { Head, router } from '@inertiajs/react';
import { useState } from 'react';
type Item = {
    name: string;
    version: string;
    active: boolean;
    update?: string | null;
};
type Snapshot = {
    wordpress: string;
    php: string;
    https: boolean;
    core_update?: string | null;
    plugins: Item[];
    themes: Item[];
};
type Site = {
    id: number;
    name: string;
    url: string;
    status: string;
    is_demo: boolean;
};
type Connection = {
    website_id: number;
    synced_at: string | null;
    token_expires_at: string | null;
    pair_expires_at: string | null;
    snapshot: Snapshot | null;
};
export default function WordpressConnections({
    workspaceId,
    canManage,
    sites,
    connections,
    pairCode,
}: {
    workspaceId: number;
    canManage: boolean;
    sites: Site[];
    connections: Connection[];
    pairCode: { websiteId: number; code: string } | null;
}) {
    const [selected, setSelected] = useState<number | null>(null);
    const [authorized, setAuthorized] = useState(false);
    return (
        <main className="mx-auto max-w-7xl space-y-6 p-4 md:p-8">
            <Head title="WordPress connections" />
            <h1 className="text-3xl font-semibold">WordPress connections</h1>
            <p className="text-sm text-muted-foreground">
                Pair an authorized website with the read-only connector.
                Snapshots are reported by the installed plugin, not
                independently verified.
            </p>
            {pairCode && (
                <section className="rounded-xl border p-4">
                    <h2 className="font-semibold">
                        One-time pairing code (expires in 10 minutes)
                    </h2>
                    <code className="block py-3 break-all">
                        {pairCode.code}
                    </code>
                    <p>
                        Paste into the trusted WordPress connector. Do not share
                        this code.
                    </p>
                </section>
            )}
            {sites.map((site) => {
                const c = connections.find((x) => x.website_id === site.id);
                return (
                    <section
                        key={site.id}
                        className="space-y-3 rounded-xl border bg-card p-5"
                    >
                        <h2 className="font-semibold">{site.name}</h2>
                        <p className="text-sm break-all text-muted-foreground">
                            {site.url}
                        </p>
                        <p className="text-sm">
                            {c?.synced_at
                                ? 'Last reported: ' +
                                  new Date(c.synced_at).toLocaleString()
                                : c?.token_expires_at
                                  ? 'Paired; no snapshot'
                                  : 'Not synced'}
                        </p>
                        {c?.snapshot && (
                            <>
                                <p>
                                    WordPress {c.snapshot.wordpress} · PHP{' '}
                                    {c.snapshot.php} · HTTPS{' '}
                                    {c.snapshot.https
                                        ? 'reported'
                                        : 'not reported'}
                                </p>
                                <p>
                                    Core update:{' '}
                                    {c.snapshot.core_update || 'None reported'}
                                </p>
                                <div className="grid gap-3 md:grid-cols-2">
                                    {(['plugins', 'themes'] as const).map(
                                        (type) => (
                                            <div key={type}>
                                                <h3 className="font-medium capitalize">
                                                    {type}
                                                </h3>
                                                {c.snapshot?.[type].map(
                                                    (item, i) => (
                                                        <p
                                                            key={i}
                                                            className="text-sm"
                                                        >
                                                            {item.name}{' '}
                                                            {item.version}{' '}
                                                            {item.active
                                                                ? '(active)'
                                                                : ''}{' '}
                                                            {item.update
                                                                ? '→ ' +
                                                                  item.update
                                                                : ''}
                                                        </p>
                                                    ),
                                                )}
                                            </div>
                                        ),
                                    )}
                                </div>
                            </>
                        )}
                        {canManage && (
                            <div className="flex flex-wrap items-center gap-3">
                                {!site.is_demo &&
                                    site.status === 'active' &&
                                    site.url.startsWith('https://') && (
                                        <button
                                            className="rounded border px-3 py-2"
                                            onClick={() => {
                                                setSelected(site.id);
                                                setAuthorized(false);
                                            }}
                                        >
                                            Pair / rotate
                                        </button>
                                    )}
                                {c && (
                                    <button
                                        className="rounded border px-3 py-2"
                                        onClick={() => {
                                            if (
                                                confirm(
                                                    'Revoke this connection and remove its snapshot?',
                                                )
                                            )
                                                router.post(
                                                    '/modules/wordpress/' +
                                                        site.id,
                                                    {
                                                        expected_workspace_id:
                                                            workspaceId,
                                                        action: 'revoke',
                                                    },
                                                );
                                        }}
                                    >
                                        Revoke
                                    </button>
                                )}
                            </div>
                        )}
                        {selected === site.id && (
                            <div className="space-y-2">
                                <label className="flex gap-2">
                                    <input
                                        type="checkbox"
                                        checked={authorized}
                                        onChange={(e) =>
                                            setAuthorized(e.target.checked)
                                        }
                                    />{' '}
                                    I am authorized to connect this website and
                                    collect its inventory.
                                </label>
                                <button
                                    disabled={!authorized}
                                    className="rounded bg-primary px-3 py-2 text-primary-foreground disabled:opacity-50"
                                    onClick={() =>
                                        router.post(
                                            '/modules/wordpress/' + site.id,
                                            {
                                                expected_workspace_id:
                                                    workspaceId,
                                                action: 'pair',
                                                authorized,
                                            },
                                            {
                                                onSuccess: () =>
                                                    setSelected(null),
                                            },
                                        )
                                    }
                                >
                                    Generate pairing code
                                </button>
                            </div>
                        )}
                    </section>
                );
            })}
            {!sites.length && <p>No WordPress websites in this workspace.</p>}
        </main>
    );
}
