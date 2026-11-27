<?php

return [
    [
        'key' => 'catalog',
        'route' => 'admin.catalog.index',
        'label' => 'catalog.nav.catalog',
        'icon' => 'clipboard',
        'roles' => ['admin'],
        'order' => 31,
        'active' => 'admin.catalog.*',
    ],
    [
        'key' => 'catalog-tutor',
        'route' => 'tutor.catalog.index',
        'label' => 'catalog.nav.my_catalog',
        'icon' => 'clipboard',
        'roles' => ['tutor'],
        'hide_for_roles' => ['admin'], // the admin entry already covers every cycle
        'order' => 32,
        'active' => 'tutor.catalog.*',
    ],
];
