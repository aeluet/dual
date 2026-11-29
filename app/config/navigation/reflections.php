<?php

// E12 menu entries (contract: config/navigation/core.php).
return [
    [
        'key' => 'student-reflections',
        'route' => 'student.reflections.index',
        'label' => 'reflections.nav.mine',
        'icon' => 'clipboard',
        'roles' => ['student'],
        'order' => 22,
        'active' => 'student.reflections.*',
        'feature' => 'reflections',
    ],
];
