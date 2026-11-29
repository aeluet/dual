<?php

// E16 menu entry (contract: config/navigation/core.php).
return [
    [
        'key' => 'admin-exports',
        'route' => 'admin.exports.index',
        'label' => 'exports.nav.exports',
        'icon' => 'document',
        'roles' => ['admin'],
        'order' => 48,
        'active' => 'admin.exports.*',
    ],
];
