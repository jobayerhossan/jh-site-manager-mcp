export type ClientRecord = {
    id: number;
    name: string;
    contact_name: string | null;
    email: string | null;
    phone: string | null;
    status: string;
    notes: string | null;
    websites_count: number;
};

export type WebsiteRecord = {
    id: number;
    name: string;
    url: string;
    client_id: number | null;
    client: { id: number; name: string } | null;
    status: string;
    platform: string;
    is_demo: boolean;
};

export type Pagination<T> = {
    data: T[];
    total: number;
    from: number | null;
    to: number | null;
    prev_page_url: string | null;
    next_page_url: string | null;
};

export type InventoryProps<T> = {
    records: Pagination<T>;
    filters: { q?: string; status?: string; client_id?: number | string };
    workspaceId: number;
    canManage: boolean;
};
