<?php

return [
    'local_mcp' => env('SITE_MANAGER_LOCAL_MCP', false),
    'remote_mcp' => env('SITE_MANAGER_REMOTE_MCP', false),
    'mcp_origin' => env('SITE_MANAGER_MCP_ORIGIN'),
    'modules' => [
        'websites' => 'Websites',
        'clients' => 'Clients',
        'uptime' => 'Uptime Monitoring',
        'updates' => 'Updates',
        'security' => 'Security',
        'tasks' => 'Maintenance Tasks',
        'renewals' => 'Renewals',
        'reports' => 'Reports',
        'mcp-connections' => 'MCP Connections',
        'mcp-tools' => 'MCP Tools',
        'permissions' => 'Permissions',
        'activity' => 'Activity Logs',
    ],
];
