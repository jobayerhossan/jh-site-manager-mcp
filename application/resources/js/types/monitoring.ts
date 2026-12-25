import type { WebsiteRecord } from '@/types/inventory';

export type Check = {
    id: number;
    target_url: string;
    checked_at: string;
    outcome: 'up' | 'down' | 'unknown';
    response_ms: number | null;
    http_status: number | null;
    tls_expires_at: string | null;
    reason: string | null;
};

export type MonitoringWebsite = WebsiteRecord & {
    monitor: {
        enabled: boolean;
        approved_url: string;
        next_check_at: string | null;
    } | null;
    latest_check: Check | null;
};

export type Incident = {
    id: number;
    target_url: string;
    started_at: string;
    resolved_at: string | null;
    closed_at: string | null;
    closure_reason: string | null;
    reason: string | null;
};
