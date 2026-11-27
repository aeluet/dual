<?php

return [
    [
        'key' => 'imports',
        'route' => 'admin.imports.index',
        'label' => 'imports.nav.imports',
        'icon' => 'upload',
        'roles' => ['admin'],
        'order' => 30,
        'active' => 'admin.imports.*',
    ],
];
