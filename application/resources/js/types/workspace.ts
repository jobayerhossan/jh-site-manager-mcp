export type WorkspaceSummary = {
    activeWorkspace: {
        id: number;
        name: string;
        role: string;
        members: number;
    } | null;
    workspaces: { id: number; name: string }[];
};
