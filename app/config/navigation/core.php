<?php

/*
| Navigation entries (UX-02). One file per epic in config/navigation/*.php; the layout
| never changes. Each entry:
|   key      unique id
|   route    route name (the link)
|   label    translation key
|   icon     <x-icon> name
|   roles    roles that see it (any of them)
|   order    position (lower first). Reserve: 0-9 core, 10-19 placements, 20-29 tutoring,
|            30-39 imports/catalogue, 40-49 staff/admin, 90+ misc
|   active   route name pattern(s) that mark it as current (optional, default = route)
|   feature  config('dual.features.<x>') flag that must be on (optional)
|   can      Gate ability the user must have (optional)
*/

return [
    [
        'key' => 'home',
        'route' => 'home',
        'label' => 'nav.home',
        'icon' => 'home',
        'roles' => ['admin', 'tutor', 'student'],
        'order' => 0,
        'active' => 'home',
    ],
];
