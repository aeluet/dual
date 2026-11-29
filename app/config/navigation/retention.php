<?php

// E15 menu entry (contract: config/navigation/core.php). Admin: retention, purge list, report ZIPs.
return [
    [
        'key' => 'admin-retention',
        'route' => 'admin.retention.index',
        'label' => 'retention.nav.retention',
        'icon' => 'shield',
        'roles' => ['admin'],
        'order' => 48,
        'active' => 'admin.retention.*',
    ],
];
