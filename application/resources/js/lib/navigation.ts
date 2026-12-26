import {
    Activity,
    Bot,
    CalendarClock,
    ClipboardList,
    FileChartColumn,
    Globe,
    History,
    LayoutDashboard,
    Plug,
    Settings,
    ShieldCheck,
    ShieldEllipsis,
    Users,
    Wrench,
} from 'lucide-react';
import type { NavItem } from '@/types';

export const navigationGroups: { label: string; items: NavItem[] }[] = [
    {
        label: 'Workspace',
        items: [
            { title: 'Overview', href: '/dashboard', icon: LayoutDashboard },
            { title: 'Websites', href: '/modules/websites', icon: Globe },
            { title: 'Clients', href: '/modules/clients', icon: Users },
        ],
    },
    {
        label: 'Operations',
        items: [
            {
                title: 'Uptime Monitoring',
                href: '/modules/uptime',
                icon: Activity,
            },
            {
                title: 'WordPress Connections',
                href: '/modules/wordpress',
                icon: Plug,
            },
            { title: 'Updates', href: '/modules/updates', icon: Wrench },
            { title: 'Security', href: '/modules/security', icon: ShieldCheck },
            {
                title: 'Maintenance Tasks',
                href: '/modules/tasks',
                icon: ClipboardList,
            },
            {
                title: 'Renewals',
                href: '/modules/renewals',
                icon: CalendarClock,
            },
            {
                title: 'Reports',
                href: '/modules/reports',
                icon: FileChartColumn,
            },
        ],
    },
    {
        label: 'AI & Access',
        items: [
            {
                title: 'MCP Connections',
                href: '/modules/mcp-connections',
                icon: Plug,
            },
            { title: 'MCP Tools', href: '/modules/mcp-tools', icon: Bot },
            {
                title: 'Permissions',
                href: '/modules/permissions',
                icon: ShieldEllipsis,
            },
            {
                title: 'Activity Logs',
                href: '/modules/activity',
                icon: History,
            },
            { title: 'Settings', href: '/settings/profile', icon: Settings },
        ],
    },
];
