<?php

// E16 · RF-TAR-07 menu entry (contract: config/navigation/core.php).
return [
    [
        'key' => 'tutor-notifications',
        'route' => 'tutor.digest.preferences',
        'label' => 'digest.nav.preferences',
        'icon' => 'mail',
        'roles' => ['tutor'],
        'order' => 95,
        'active' => 'tutor.digest.*',
    ],
];
