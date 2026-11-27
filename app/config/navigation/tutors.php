<?php

// E6 · tutor assignment and cycles (admin only).
return [
    [
        'key' => 'tutors',
        'route' => 'admin.tutors.index',
        'label' => 'tutors.nav.tutors',
        'icon' => 'clipboard',
        'roles' => ['admin'],
        'order' => 41,
        'active' => 'admin.tutors.*',
    ],
];
