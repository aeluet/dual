<?php

return [
    [
        'key' => 'staff',
        'route' => 'admin.users.index',
        'label' => 'nav.staff',
        'icon' => 'users',
        'roles' => ['admin'],
        'order' => 40,
        'active' => 'admin.users.*',
    ],
];
