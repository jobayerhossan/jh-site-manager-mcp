import type { Check } from '@/types/monitoring';

export function MonitorStatus({ outcome }: { outcome: string }) {
    const style =
        outcome === 'up'
            ? 'bg-emerald-500/10 text-emerald-700 dark:text-emerald-300'
            : outcome === 'down'
              ? 'bg-red-500/10 text-red-700 dark:text-red-300'
              : 'bg-muted text-muted-foreground';
    return (
        <span
            className={
                'inline-flex items-center rounded-full px-2.5 py-1 text-xs font-medium ' +
                style
            }
        >
            {outcome === 'up' ? 'Up' : outcome === 'down' ? 'Down' : 'Unknown'}
        </span>
    );
}
export function displayDate(value: string | null | undefined) {
    if (!value) return '—';
    const date = new Date(
        value.includes('T') ? value : value.replace(' ', 'T') + 'Z',
    );
    return Number.isNaN(date.getTime()) ? '—' : date.toLocaleString();
}
export function checkReason(check: Check) {
    return check.reason?.replaceAll('_', ' ') ?? 'HTTP response received';
}
