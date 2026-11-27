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
        'order' => 32,
        'active' => 'tutor.catalog.*',
    ],
];
