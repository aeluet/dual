<?php

// E5 · "Mis alumnos" for admins and tutors; the student never sees it (RF-LST-04, UX-02).
return [
    [
        'key' => 'placements',
        'route' => 'placements.index',
        'label' => 'students.nav.list',
        'icon' => 'users',
        'roles' => ['admin', 'tutor'],
        'order' => 10,
        'active' => ['placements.*', 'admin.placements.*'],
    ],
];
