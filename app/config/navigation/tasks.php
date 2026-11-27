<?php

// E7/E8 menu entries (contract: config/navigation/core.php).
return [
    [
        'key' => 'tutor-tasks',
        'route' => 'tutor.tasks.index',
        'label' => 'tasks.nav.my_tasks',
        'icon' => 'clipboard',
        'roles' => ['tutor'],
        'order' => 20,
        'active' => 'tutor.tasks.*',
    ],
    [
        'key' => 'tutor-student-access',
        'route' => 'tutor.student-access.index',
        'label' => 'invitations.nav.student_access',
        'icon' => 'mail',
        'roles' => ['tutor'],
        'order' => 25,
        'active' => 'tutor.student-access.*',
    ],
    [
        'key' => 'admin-tasks',
        'route' => 'admin.tasks.index',
        'label' => 'tasks.nav.admin_overview',
        'icon' => 'flag',
        'roles' => ['admin'],
        'order' => 45,
        'active' => 'admin.tasks.*',
    ],
];
