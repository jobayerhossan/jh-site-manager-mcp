import { Link, usePage } from '@inertiajs/react';
import { Search } from 'lucide-react';
import { useState } from 'react';
import { Breadcrumbs } from '@/components/breadcrumbs';
import { SidebarTrigger } from '@/components/ui/sidebar';
import { navigationGroups } from '@/lib/navigation';
import type { BreadcrumbItem as BreadcrumbItemType } from '@/types';
import type { WorkspaceSummary } from '@/types/workspace';

export function AppSidebarHeader({
    breadcrumbs = [],
}: {
    breadcrumbs?: BreadcrumbItemType[];
}) {
    const [query, setQuery] = useState('');
    const context = usePage().props.workspaceContext as WorkspaceSummary | null;
    const results = navigationGroups
        .flatMap((group) => group.items)
        .filter((item) =>
            item.title.toLowerCase().includes(query.trim().toLowerCase()),
        );
    return (
        <header className="flex h-16 shrink-0 items-center justify-between gap-3 border-b border-border bg-card px-4 md:px-6">
            <div className="flex min-w-0 items-center gap-2">
                <SidebarTrigger className="-ml-1" />
                <Breadcrumbs breadcrumbs={breadcrumbs} />
            </div>
            {context?.activeWorkspace && (
                <div className="relative w-36 min-w-0 sm:w-60">
                    <label htmlFor="navigation-search" className="sr-only">
                        Search navigation
                    </label>
                    <Search className="absolute top-2.5 left-2.5 size-4 text-muted-foreground" />
                    <input
                        id="navigation-search"
                        aria-label="Search navigation"
                        placeholder="Find a section"
                        value={query}
                        onChange={(event) => setQuery(event.target.value)}
                        onKeyDown={(event) => {
                            if (event.key === 'Escape') setQuery('');
                        }}
                        className="h-9 w-full rounded-md border bg-background pr-2 pl-8 text-sm outline-none focus:ring-2 focus:ring-ring/40"
                    />
                    {query.trim() && (
                        <div className="absolute top-11 right-0 z-50 w-56 rounded-lg border bg-popover p-1 shadow-lg">
                            {results.length ? (
                                results.map((item) => (
                                    <Link
                                        key={item.title}
                                        href={item.href}
                                        onClick={() => setQuery('')}
                                        className="block rounded px-3 py-2 text-sm hover:bg-accent"
                                    >
                                        {item.title}
                                    </Link>
                                ))
                            ) : (
                                <p className="px-3 py-2 text-sm text-muted-foreground">
                                    No matching sections.
                                </p>
                            )}
                        </div>
                    )}
                </div>
            )}
        </header>
    );
}
