import { Head, Link, router, useForm } from '@inertiajs/react';
import { Building2, Globe, Plus, Search, Pencil, X } from 'lucide-react';
import { useState } from 'react';
import type { FormEvent, ReactNode } from 'react';
import type {
    ClientRecord,
    InventoryProps,
    WebsiteRecord,
} from '@/types/inventory';

type RecordType = ClientRecord | WebsiteRecord;
type ClientOption = { id: number; name: string; status: string };
type Props = InventoryProps<RecordType> & {
    kind: 'clients' | 'websites';
    clients?: ClientOption[];
};
type Data = {
    expected_workspace_id: number;
    name: string;
    contact_name: string;
    email: string;
    phone: string;
    notes: string;
    url: string;
    client_id: string;
    platform: string;
    status: string;
};

const control =
    'w-full rounded-md border border-input bg-background px-3 py-2 text-sm outline-none focus-visible:ring-2 focus-visible:ring-ring';
const button =
    'inline-flex items-center justify-center gap-2 rounded-md px-4 py-2 text-sm font-medium disabled:opacity-50';
const primary = button + ' bg-primary text-primary-foreground hover:opacity-90';
const secondary = button + ' border bg-background hover:bg-accent';
const capitalize = (s: string) =>
    s === 'woocommerce'
        ? 'WooCommerce'
        : s === 'wordpress'
          ? 'WordPress'
          : s.charAt(0).toUpperCase() + s.slice(1);
const isWebsite = (record: RecordType): record is WebsiteRecord =>
    'url' in record;

function Field({
    label,
    error,
    children,
}: {
    label: string;
    error?: string;
    children: ReactNode;
}) {
    return (
        <label className="block space-y-1.5">
            <span className="text-sm font-medium">{label}</span>
            {children}
            {error && (
                <span className="block text-xs text-destructive" role="alert">
                    {error}
                </span>
            )}
        </label>
    );
}

export default function InventoryPage({
    kind,
    clients = [],
    records,
    filters,
    workspaceId,
    canManage,
}: Props) {
    const website = kind === 'websites';
    const title = website ? 'Websites' : 'Clients';
    const singular = website ? 'website' : 'client';
    const path = '/modules/' + kind;
    const statuses = website
        ? ['active', 'paused', 'archived']
        : ['active', 'inactive', 'archived'];
    const [query, setQuery] = useState(filters.q ?? '');
    const [status, setStatus] = useState(filters.status ?? '');
    const [clientFilter, setClientFilter] = useState(
        String(filters.client_id ?? ''),
    );
    const [editing, setEditing] = useState<number | 'new' | null>(null);
    const blank: Data = {
        expected_workspace_id: workspaceId,
        name: '',
        contact_name: '',
        email: '',
        phone: '',
        notes: '',
        url: '',
        client_id: '',
        platform: 'wordpress',
        status: 'active',
    };
    const form = useForm<Data>(blank);
    function open(record?: RecordType) {
        form.clearErrors();
        form.setData({
            ...blank,
            ...(record ? { name: record.name, status: record.status } : {}),
            ...(record && isWebsite(record)
                ? {
                      url: record.url,
                      client_id: String(record.client_id ?? ''),
                      platform: record.platform,
                  }
                : record
                  ? {
                        contact_name: record.contact_name ?? '',
                        email: record.email ?? '',
                        phone: record.phone ?? '',
                        notes: record.notes ?? '',
                    }
                  : {}),
        });
        setEditing(record?.id ?? 'new');
    }
    function save(event: FormEvent) {
        event.preventDefault();
        const opts = {
            preserveScroll: true,
            onSuccess: () => {
                setEditing(null);
                form.clearErrors();
            },
        };
        if (editing === 'new') {
            form.post(path, opts);
        } else if (editing !== null) {
            form.patch(path + '/' + editing, opts);
        }
    }
    function search(event: FormEvent) {
        event.preventDefault();
        router.get(
            path,
            {
                q: query || undefined,
                status: status || undefined,
                client_id: website ? clientFilter || undefined : undefined,
            },
            { preserveState: true, replace: true },
        );
    }
    const Icon = website ? Globe : Building2;
    return (
        <>
            <Head title={title} />
            <main className="mx-auto w-full max-w-7xl space-y-6 px-4 py-6 md:px-8 md:py-8">
                <header className="flex flex-wrap items-start justify-between gap-4">
                    <div>
                        <h1 className="text-3xl font-semibold tracking-tight">
                            {title}
                        </h1>
                        <p className="mt-1 text-sm text-muted-foreground">
                            {website
                                ? 'Keep your website inventory organized by client. Monitoring is not yet enabled.'
                                : 'Manage client contacts and their website relationships.'}
                        </p>
                    </div>
                    {canManage && (
                        <button className={primary} onClick={() => open()}>
                            <Plus className="size-4" /> Add {singular}
                        </button>
                    )}
                </header>
                {editing !== null && canManage && (
                    <section
                        className="rounded-xl border bg-card p-5 md:p-6"
                        aria-label={
                            editing === 'new'
                                ? 'Add ' + singular
                                : 'Edit ' + singular
                        }
                    >
                        <div className="mb-5 flex items-center justify-between">
                            <h2 className="text-lg font-semibold">
                                {editing === 'new' ? 'Add ' : 'Edit '}
                                {singular}
                            </h2>
                            <button
                                onClick={() => setEditing(null)}
                                className={secondary}
                                aria-label="Close editor"
                            >
                                <X className="size-4" />
                            </button>
                        </div>
                        <form onSubmit={save} className="space-y-5">
                            <div className="grid gap-4 md:grid-cols-2">
                                <Field label="Name" error={form.errors.name}>
                                    <input
                                        className={control}
                                        required
                                        maxLength={160}
                                        value={form.data.name}
                                        onChange={(e) =>
                                            form.setData('name', e.target.value)
                                        }
                                    />
                                </Field>
                                <Field
                                    label="Status"
                                    error={form.errors.status}
                                >
                                    <select
                                        className={control}
                                        value={form.data.status}
                                        onChange={(e) =>
                                            form.setData(
                                                'status',
                                                e.target.value,
                                            )
                                        }
                                    >
                                        {statuses.map((s) => (
                                            <option key={s} value={s}>
                                                {capitalize(s)}
                                            </option>
                                        ))}
                                    </select>
                                </Field>
                                {website ? (
                                    <>
                                        <Field
                                            label="Website URL"
                                            error={form.errors.url}
                                        >
                                            <input
                                                type="url"
                                                className={control}
                                                required
                                                maxLength={512}
                                                placeholder="https://example.test"
                                                value={form.data.url}
                                                onChange={(e) =>
                                                    form.setData(
                                                        'url',
                                                        e.target.value,
                                                    )
                                                }
                                            />
                                        </Field>
                                        <Field
                                            label="Client"
                                            error={form.errors.client_id}
                                        >
                                            <select
                                                className={control}
                                                value={form.data.client_id}
                                                onChange={(e) =>
                                                    form.setData(
                                                        'client_id',
                                                        e.target.value,
                                                    )
                                                }
                                            >
                                                <option value="">
                                                    Unassigned
                                                </option>
                                                {clients.map((c) => (
                                                    <option
                                                        key={c.id}
                                                        value={c.id}
                                                    >
                                                        {c.name}
                                                        {c.status !== 'active'
                                                            ? ' (' +
                                                              c.status +
                                                              ')'
                                                            : ''}
                                                    </option>
                                                ))}
                                            </select>
                                        </Field>
                                        <Field
                                            label="Platform"
                                            error={form.errors.platform}
                                        >
                                            <select
                                                className={control}
                                                value={form.data.platform}
                                                onChange={(e) =>
                                                    form.setData(
                                                        'platform',
                                                        e.target.value,
                                                    )
                                                }
                                            >
                                                {[
                                                    'wordpress',
                                                    'woocommerce',
                                                    'other',
                                                ].map((p) => (
                                                    <option key={p} value={p}>
                                                        {capitalize(p)}
                                                    </option>
                                                ))}
                                            </select>
                                        </Field>
                                    </>
                                ) : (
                                    <>
                                        <Field
                                            label="Contact name"
                                            error={form.errors.contact_name}
                                        >
                                            <input
                                                className={control}
                                                maxLength={160}
                                                value={form.data.contact_name}
                                                onChange={(e) =>
                                                    form.setData(
                                                        'contact_name',
                                                        e.target.value,
                                                    )
                                                }
                                            />
                                        </Field>
                                        <Field
                                            label="Email"
                                            error={form.errors.email}
                                        >
                                            <input
                                                className={control}
                                                type="email"
                                                maxLength={254}
                                                value={form.data.email}
                                                onChange={(e) =>
                                                    form.setData(
                                                        'email',
                                                        e.target.value,
                                                    )
                                                }
                                            />
                                        </Field>
                                        <Field
                                            label="Phone"
                                            error={form.errors.phone}
                                        >
                                            <input
                                                className={control}
                                                type="tel"
                                                maxLength={60}
                                                value={form.data.phone}
                                                onChange={(e) =>
                                                    form.setData(
                                                        'phone',
                                                        e.target.value,
                                                    )
                                                }
                                            />
                                        </Field>
                                        <Field
                                            label="Notes"
                                            error={form.errors.notes}
                                        >
                                            <textarea
                                                className={control}
                                                rows={3}
                                                maxLength={4000}
                                                value={form.data.notes}
                                                onChange={(e) =>
                                                    form.setData(
                                                        'notes',
                                                        e.target.value,
                                                    )
                                                }
                                            />
                                        </Field>
                                    </>
                                )}
                            </div>
                            {form.errors.expected_workspace_id && (
                                <p className="text-sm text-destructive">
                                    {form.errors.expected_workspace_id}
                                </p>
                            )}
                            <div className="flex flex-wrap gap-2">
                                <button
                                    type="submit"
                                    disabled={form.processing}
                                    className={primary}
                                >
                                    {form.processing
                                        ? 'Saving…'
                                        : 'Save ' + singular}
                                </button>
                                <button
                                    type="button"
                                    className={secondary}
                                    onClick={() => setEditing(null)}
                                >
                                    Cancel
                                </button>
                            </div>
                        </form>
                    </section>
                )}
                <section className="overflow-hidden rounded-xl border bg-card">
                    <form
                        onSubmit={search}
                        className="flex flex-wrap items-end gap-3 border-b p-4"
                    >
                        <label className="min-w-44 flex-1 space-y-1">
                            <span className="text-xs font-medium text-muted-foreground">
                                Search
                            </span>
                            <input
                                className={control}
                                value={query}
                                maxLength={160}
                                onChange={(e) => setQuery(e.target.value)}
                                placeholder={'Search ' + kind + '…'}
                            />
                        </label>
                        <label className="space-y-1">
                            <span className="text-xs font-medium text-muted-foreground">
                                Status
                            </span>
                            <select
                                className={control}
                                value={status}
                                onChange={(e) => setStatus(e.target.value)}
                            >
                                <option value="">All statuses</option>
                                {statuses.map((s) => (
                                    <option key={s} value={s}>
                                        {capitalize(s)}
                                    </option>
                                ))}
                            </select>
                        </label>
                        {website && (
                            <label className="min-w-32 space-y-1">
                                <span className="text-xs font-medium text-muted-foreground">
                                    Client
                                </span>
                                <select
                                    className={control}
                                    value={clientFilter}
                                    onChange={(e) =>
                                        setClientFilter(e.target.value)
                                    }
                                >
                                    <option value="">All clients</option>
                                    {clients.map((c) => (
                                        <option key={c.id} value={c.id}>
                                            {c.name}
                                        </option>
                                    ))}
                                </select>
                            </label>
                        )}
                        <button type="submit" className={secondary}>
                            <Search className="size-4" /> Filter
                        </button>
                    </form>
                    {records.data.length === 0 ? (
                        <div className="px-4 py-12 text-center">
                            <Icon className="mx-auto size-9 text-muted-foreground" />
                            <h2 className="mt-3 font-semibold">
                                No {kind} found
                            </h2>
                            <p className="mt-1 text-sm text-muted-foreground">
                                {records.total === 0 &&
                                !query &&
                                !status &&
                                !clientFilter
                                    ? 'Add your first record to get started.'
                                    : 'Try changing your search or filters.'}
                            </p>
                        </div>
                    ) : (
                        <div className="overflow-x-auto">
                            <table className="w-full min-w-[650px] text-left text-sm">
                                <thead className="border-b bg-muted/40 text-xs text-muted-foreground">
                                    <tr>
                                        <th className="p-4 font-medium">
                                            Name
                                        </th>
                                        <th className="p-4 font-medium">
                                            {website ? 'Client' : 'Contact'}
                                        </th>
                                        <th className="p-4 font-medium">
                                            {website ? 'Platform' : 'Websites'}
                                        </th>
                                        <th className="p-4 font-medium">
                                            Status
                                        </th>
                                        {canManage && (
                                            <th className="p-4 text-right font-medium">
                                                Actions
                                            </th>
                                        )}
                                    </tr>
                                </thead>
                                <tbody>
                                    {records.data.map((record) => (
                                        <tr
                                            key={record.id}
                                            className="border-b last:border-b-0 hover:bg-muted/20"
                                        >
                                            <td className="max-w-[260px] p-4">
                                                <div className="font-semibold break-words">
                                                    {record.name}
                                                </div>
                                                {isWebsite(record) && (
                                                    <p className="mt-1 text-xs break-all text-muted-foreground">
                                                        {record.url}
                                                        {record.is_demo
                                                            ? ' · Demo'
                                                            : ''}
                                                    </p>
                                                )}
                                            </td>
                                            <td className="max-w-[220px] p-4 break-words">
                                                {isWebsite(record) ? (
                                                    (record.client?.name ??
                                                    'Unassigned')
                                                ) : (
                                                    <>
                                                        <div>
                                                            {record.contact_name ||
                                                                '—'}
                                                        </div>
                                                        <div className="mt-1 text-xs text-muted-foreground">
                                                            {record.email ||
                                                                record.phone ||
                                                                ''}
                                                        </div>
                                                    </>
                                                )}
                                            </td>
                                            <td className="p-4">
                                                {isWebsite(record) ? (
                                                    capitalize(record.platform)
                                                ) : (
                                                    <Link
                                                        className="text-primary underline underline-offset-2"
                                                        href={
                                                            '/modules/websites?client_id=' +
                                                            record.id
                                                        }
                                                    >
                                                        {record.websites_count}
                                                    </Link>
                                                )}
                                            </td>
                                            <td className="p-4">
                                                <span
                                                    className={
                                                        'inline-flex rounded-full border px-2.5 py-1 text-xs font-medium ' +
                                                        (record.status ===
                                                        'active'
                                                            ? 'border-emerald-300/60 bg-emerald-500/10 text-emerald-700 dark:text-emerald-300'
                                                            : 'bg-muted text-muted-foreground')
                                                    }
                                                >
                                                    {capitalize(record.status)}
                                                </span>
                                            </td>
                                            {canManage && (
                                                <td className="p-4 text-right">
                                                    <button
                                                        className={secondary}
                                                        onClick={() =>
                                                            open(record)
                                                        }
                                                        aria-label={
                                                            'Edit ' +
                                                            record.name
                                                        }
                                                    >
                                                        <Pencil className="size-3.5" />{' '}
                                                        Edit
                                                    </button>
                                                </td>
                                            )}
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    )}
                    <footer className="flex flex-wrap items-center justify-between gap-3 border-t p-4 text-sm text-muted-foreground">
                        <span>
                            {records.from ?? 0}–{records.to ?? 0} of{' '}
                            {records.total} records
                        </span>
                        <div className="flex gap-2">
                            {records.prev_page_url && (
                                <Link
                                    className={secondary}
                                    href={records.prev_page_url}
                                >
                                    Previous
                                </Link>
                            )}
                            {records.next_page_url && (
                                <Link
                                    className={secondary}
                                    href={records.next_page_url}
                                >
                                    Next
                                </Link>
                            )}
                        </div>
                    </footer>
                </section>
                {!canManage && (
                    <p className="text-sm text-muted-foreground">
                        Your workspace role has read-only access to this
                        inventory.
                    </p>
                )}
            </main>
        </>
    );
}
