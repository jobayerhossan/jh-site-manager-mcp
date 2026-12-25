import { Link, router, usePage } from '@inertiajs/react';
import { BookOpen, Building2 } from 'lucide-react';
import AppLogo from '@/components/app-logo';
import { NavFooter } from '@/components/nav-footer';
import { NavMain } from '@/components/nav-main';
import { NavUser } from '@/components/nav-user';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { navigationGroups } from '@/lib/navigation';
import type { WorkspaceSummary } from '@/types/workspace';

export function AppSidebar() {
    const context = usePage().props.workspaceContext as
        | WorkspaceSummary
        | null
        | undefined;
    return (
        <Sidebar collapsible="icon" variant="inset">
            <SidebarHeader className="gap-3">
                <SidebarMenu>
                    <SidebarMenuItem>
                        <SidebarMenuButton size="lg" asChild>
                            <Link href="/dashboard">
                                <AppLogo />
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
                {context?.activeWorkspace && (
                    <div className="rounded-lg border border-sidebar-border px-3 py-2 group-data-[collapsible=icon]:hidden">
                        <label
                            htmlFor="workspace-select"
                            className="flex items-center gap-1.5 text-xs text-sidebar-foreground/75"
                        >
                            <Building2 className="size-3.5" /> Workspace
                        </label>
                        <select
                            id="workspace-select"
                            value={context.activeWorkspace.id}
                            onChange={(event) =>
                                router.post('/workspace/switch', {
                                    workspace_id: Number(event.target.value),
                                })
                            }
                            className="mt-1 w-full truncate rounded bg-sidebar text-sm font-medium text-sidebar-foreground focus:outline-1 focus:outline-sidebar-ring"
                        >
                            {context.workspaces.map((item) => (
                                <option key={item.id} value={item.id}>
                                    {item.name}
                                </option>
                            ))}
                        </select>
                    </div>
                )}
            </SidebarHeader>
            <SidebarContent className="gap-2">
                {context?.activeWorkspace ? (
                    navigationGroups.map((group) => (
                        <NavMain
                            key={group.label}
                            label={group.label}
                            items={group.items}
                        />
                    ))
                ) : (
                    <NavMain
                        label="Workspace"
                        items={[
                            navigationGroups[0].items[0],
                            navigationGroups[2].items[4],
                        ]}
                    />
                )}
            </SidebarContent>
            <SidebarFooter>
                <NavFooter
                    items={[
                        {
                            title: 'Documentation',
                            href: 'https://github.com/jobayerhossan/jh-site-manager-mcp',
                            icon: BookOpen,
                        },
                    ]}
                    className="mt-auto"
                />
                <NavUser />
            </SidebarFooter>
        </Sidebar>
    );
}
