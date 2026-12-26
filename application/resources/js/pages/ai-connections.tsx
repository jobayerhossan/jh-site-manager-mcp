import { Head, router, useForm } from '@inertiajs/react';
import { useState } from 'react';
type Grant = {
    id: number;
    website_id: number | null;
    site_scope: 'single' | 'selected' | 'all';
    selected_website_ids: number[] | null;
    user_id: number;
    name: string;
    can_write: boolean;
    expires_at: string;
    revoked_at: string | null;
    oauth_client_id: string | null;
};
type Approval = {
    id: number;
    ai_grant_id: number;
    maintenance_record_id: number;
    expires_at: string;
};
export default function AiConnections({
    workspaceId,
    canManage,
    enabled,
    remote,
    userId,
    sites,
    grants,
    tasks,
    approvals,
    newGrant,
}: {
    workspaceId: number;
    canManage: boolean;
    enabled: boolean;
    remote: boolean;
    userId: number;
    sites: { id: number; name: string }[];
    grants: Grant[];
    tasks: { id: number; website_id: number; title: string }[];
    approvals: Approval[];
    newGrant: { token: string | null; clientId: string | null } | null;
}) {
    const form = useForm({
        expected_workspace_id: workspaceId,
        name: '',
        site_scope: 'all',
        website_id: '',
        selected_website_ids: [] as number[],
        can_write: false,
        mode: remote ? 'oauth' : 'local',
        redirect_uri: remote
            ? 'https://claude.ai/api/mcp/auth_callback'
            : 'http://127.0.0.1:3333/callback',
        authorized: false,
    });
    const [task, setTask] = useState('');
    const [grantId, setGrantId] = useState(0);
    const [overviewSite, setOverviewSite] = useState<Record<number, string>>(
        {},
    );
    const allowsSite = (g: Grant, id: number) =>
        g.site_scope === 'all' ||
        (g.site_scope === 'selected'
            ? (g.selected_website_ids ?? []).includes(id)
            : g.website_id === id);
    const [output, setOutput] = useState('');
    async function run(
        grant: number,
        tool: string,
        taskId?: number,
        approvalId?: number,
        websiteId?: number,
    ) {
        try {
            const xsrf = decodeURIComponent(
                document.cookie
                    .split('; ')
                    .find((c) => c.startsWith('XSRF-TOKEN='))
                    ?.split('=')[1] || '',
            );
            const r = await fetch('/modules/mcp-playground', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-XSRF-TOKEN': xsrf,
                },
                body: JSON.stringify({
                    expected_workspace_id: workspaceId,
                    grant_id: grant,
                    tool,
                    task_id: taskId,
                    approval_id: approvalId,
                    website_id: websiteId,
                }),
            });
            setOutput(JSON.stringify(await r.json(), null, 2));
        } catch {
            setOutput('Request failed');
        }
    }
    return (
        <main className="mx-auto max-w-7xl space-y-6 p-4 md:p-8">
            <Head title="MCP connections" />
            <h1 className="text-3xl font-semibold">
                MCP connections and permissions
            </h1>
            <p>
                Each connection is bound to this workspace and your user,
                expires after eight hours, and is read-only unless approved
                writes are enabled. Select all active websites (including future
                additions), a subset, or one website.
            </p>
            {!enabled && (
                <p className="rounded border p-4">
                    MCP is disabled. Enable only after verification in an
                    isolated development environment.
                </p>
            )}
            {enabled && canManage && (
                <form
                    className="grid gap-3 rounded-xl border p-5"
                    onSubmit={(e) => {
                        e.preventDefault();
                        form.post('/modules/mcp-connections', {
                            onSuccess: () =>
                                form.reset('name', 'authorized', 'can_write'),
                        });
                    }}
                >
                    <label>
                        Name
                        <input
                            required
                            className="block w-full rounded border p-2"
                            value={form.data.name}
                            onChange={(e) =>
                                form.setData('name', e.target.value)
                            }
                        />
                    </label>
                    <label>
                        Website access
                        <select
                            className="block w-full rounded border p-2"
                            aria-label="Website access"
                            value={form.data.site_scope}
                            onChange={(e) =>
                                form.setData('site_scope', e.target.value)
                            }
                        >
                            <option value="all">
                                All active websites (including future additions)
                            </option>
                            <option value="selected">Selected websites</option>
                            <option value="single">Single website</option>
                        </select>
                    </label>
                    {form.data.site_scope === 'single' && (
                        <label>
                            Website
                            <select
                                required
                                className="block w-full rounded border p-2"
                                aria-label="Website"
                                value={form.data.website_id}
                                onChange={(e) =>
                                    form.setData('website_id', e.target.value)
                                }
                            >
                                <option value="">Select</option>
                                {sites.map((s) => (
                                    <option key={s.id} value={s.id}>
                                        {s.name}
                                    </option>
                                ))}
                            </select>
                        </label>
                    )}
                    {form.data.site_scope === 'selected' && (
                        <fieldset className="space-y-2 rounded border p-3">
                            <legend>Choose authorized websites</legend>
                            {sites.length === 0 && (
                                <p>No active websites yet.</p>
                            )}
                            {sites.map((s) => (
                                <label key={s.id} className="block">
                                    <input
                                        type="checkbox"
                                        checked={form.data.selected_website_ids.includes(
                                            s.id,
                                        )}
                                        onChange={(e) =>
                                            form.setData(
                                                'selected_website_ids',
                                                e.target.checked
                                                    ? [
                                                          ...form.data
                                                              .selected_website_ids,
                                                          s.id,
                                                      ]
                                                    : form.data.selected_website_ids.filter(
                                                          (id) => id !== s.id,
                                                      ),
                                            )
                                        }
                                    />{' '}
                                    {s.name}
                                </label>
                            ))}
                        </fieldset>
                    )}
                    <label>
                        Authentication
                        <select
                            className="block rounded border p-2"
                            value={form.data.mode}
                            onChange={(e) =>
                                form.setData('mode', e.target.value)
                            }
                        >
                            {!remote && (
                                <option value="local">Local test bearer</option>
                            )}
                            <option value="oauth">OAuth PKCE client</option>
                        </select>
                    </label>
                    {form.data.mode === 'oauth' && (
                        <label>
                            Exact client redirect URI
                            <input
                                required
                                className="block w-full rounded border p-2"
                                value={form.data.redirect_uri}
                                onChange={(e) =>
                                    form.setData('redirect_uri', e.target.value)
                                }
                            />
                        </label>
                    )}
                    <label>
                        <input
                            type="checkbox"
                            checked={form.data.can_write}
                            onChange={(e) =>
                                form.setData('can_write', e.target.checked)
                            }
                        />{' '}
                        Allow approved task completion
                    </label>
                    <label>
                        <input
                            required
                            type="checkbox"
                            checked={form.data.authorized}
                            onChange={(e) =>
                                form.setData('authorized', e.target.checked)
                            }
                        />{' '}
                        I authorize access to management data for this selected
                        scope, including future active websites when All
                        websites is selected.
                    </label>
                    {Object.values(form.errors).map((e) => (
                        <p key={e}>{e}</p>
                    ))}
                    <button
                        disabled={form.processing}
                        className="rounded bg-primary p-2 text-primary-foreground"
                    >
                        Create connection
                    </button>
                </form>
            )}
            {newGrant && (
                <section className="rounded border p-4">
                    <p>Copy the credential now. Do not share it.</p>
                    <code className="break-all">
                        {newGrant.token || newGrant.clientId}
                    </code>
                </section>
            )}
            {grants.map((g) => (
                <section key={g.id} className="space-y-3 rounded-xl border p-5">
                    <h2 className="font-semibold">{g.name}</h2>
                    <p>
                        {g.site_scope === 'all'
                            ? 'All active websites (including future additions)'
                            : g.site_scope === 'selected'
                              ? sites
                                    .filter((s) => allowsSite(g, s.id))
                                    .map((s) => s.name)
                                    .join(', ') || 'No active selected websites'
                              : sites.find((s) => s.id === g.website_id)
                                    ?.name || 'Inactive website'}{' '}
                        · {g.can_write ? 'Approved writes' : 'Read only'} ·{' '}
                        {g.revoked_at
                            ? 'Revoked'
                            : new Date(g.expires_at).toLocaleString()}
                    </p>
                    {g.oauth_client_id && (
                        <p className="break-all">
                            OAuth client: {g.oauth_client_id}
                        </p>
                    )}
                    {enabled && canManage && !g.revoked_at && (
                        <button
                            className="rounded border p-2"
                            onClick={() =>
                                router.post(
                                    '/modules/mcp-connections/' +
                                        g.id +
                                        '/revoke',
                                    { expected_workspace_id: workspaceId },
                                )
                            }
                        >
                            Revoke
                        </button>
                    )}
                    {enabled &&
                        canManage &&
                        g.user_id === userId &&
                        !g.revoked_at && (
                            <>
                                <div className="flex flex-wrap gap-2">
                                    <button
                                        className="rounded border p-2"
                                        onClick={() =>
                                            void run(g.id, 'summary')
                                        }
                                    >
                                        Workspace summary
                                    </button>
                                    <button
                                        className="rounded border p-2"
                                        onClick={() =>
                                            void run(g.id, 'websites')
                                        }
                                    >
                                        List websites
                                    </button>
                                    <button
                                        className="rounded border p-2"
                                        onClick={() => void run(g.id, 'tasks')}
                                    >
                                        List tasks
                                    </button>
                                </div>
                                <label className="block">
                                    Website overview
                                    <select
                                        className="block w-full rounded border p-2"
                                        value={
                                            overviewSite[g.id] ??
                                            (g.website_id
                                                ? String(g.website_id)
                                                : '')
                                        }
                                        onChange={(e) =>
                                            setOverviewSite({
                                                ...overviewSite,
                                                [g.id]: e.target.value,
                                            })
                                        }
                                    >
                                        <option value="">Choose website</option>
                                        {sites
                                            .filter((s) => allowsSite(g, s.id))
                                            .map((s) => (
                                                <option key={s.id} value={s.id}>
                                                    {s.name}
                                                </option>
                                            ))}
                                    </select>
                                </label>
                                <button
                                    className="rounded border p-2 disabled:opacity-50"
                                    disabled={
                                        !(overviewSite[g.id] ?? g.website_id)
                                    }
                                    onClick={() =>
                                        void run(
                                            g.id,
                                            'overview',
                                            undefined,
                                            undefined,
                                            Number(
                                                overviewSite[g.id] ??
                                                    g.website_id,
                                            ),
                                        )
                                    }
                                >
                                    Get website overview
                                </button>
                                {g.can_write && (
                                    <>
                                        <label>
                                            Approve exact task
                                            <select
                                                className="block rounded border p-2"
                                                value={
                                                    grantId === g.id ? task : ''
                                                }
                                                onChange={(e) => {
                                                    setGrantId(g.id);
                                                    setTask(e.target.value);
                                                }}
                                            >
                                                <option value="">
                                                    Choose task
                                                </option>
                                                {tasks
                                                    .filter((t) =>
                                                        allowsSite(
                                                            g,
                                                            t.website_id,
                                                        ),
                                                    )
                                                    .map((t) => (
                                                        <option
                                                            key={t.id}
                                                            value={t.id}
                                                        >
                                                            {sites.find(
                                                                (s) =>
                                                                    s.id ===
                                                                    t.website_id,
                                                            )?.name ||
                                                                'Website'}{' '}
                                                            — {t.title}
                                                        </option>
                                                    ))}
                                            </select>
                                        </label>
                                        <button
                                            disabled={grantId !== g.id || !task}
                                            className="rounded border p-2 disabled:opacity-50"
                                            onClick={() => {
                                                if (
                                                    confirm(
                                                        'Approve completing this exact task once, within five minutes?',
                                                    )
                                                )
                                                    router.post(
                                                        '/modules/mcp-connections/' +
                                                            g.id +
                                                            '/approve',
                                                        {
                                                            expected_workspace_id:
                                                                workspaceId,
                                                            task_id:
                                                                Number(task),
                                                            authorized: true,
                                                        },
                                                    );
                                            }}
                                        >
                                            Approve once
                                        </button>
                                        {approvals
                                            .filter(
                                                (a) => a.ai_grant_id === g.id,
                                            )
                                            .map((a) => (
                                                <div key={a.id}>
                                                    <p>
                                                        Approval #{a.id} · Task
                                                        #
                                                        {
                                                            a.maintenance_record_id
                                                        }{' '}
                                                        · expires{' '}
                                                        {new Date(
                                                            a.expires_at,
                                                        ).toLocaleString()}
                                                    </p>
                                                    <button
                                                        className="rounded border p-2"
                                                        onClick={() =>
                                                            void run(
                                                                g.id,
                                                                'complete',
                                                                a.maintenance_record_id,
                                                                a.id,
                                                            )
                                                        }
                                                    >
                                                        Playground: consume
                                                        approval
                                                    </button>
                                                </div>
                                            ))}
                                    </>
                                )}
                            </>
                        )}
                </section>
            ))}
            {output && (
                <section className="rounded border p-4">
                    <h2 className="font-semibold">Playground result</h2>
                    <pre className="text-sm break-all whitespace-pre-wrap">
                        {output}
                    </pre>
                </section>
            )}
        </main>
    );
}
