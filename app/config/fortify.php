<?php

use Laravel\Fortify\Features;

/*
| Laravel Fortify (ADR-02). Headless: views are our own Blade templates
| registered in App\Providers\FortifyServiceProvider. Public registration is
| disabled: admins and tutors are invited by an admin (RF-AUT-01), students by
| their tutor (RF-AUT-02).
*/

return [
    'guard' => 'web',
    'passwords' => 'users',
    'username' => 'email',
    'email' => 'email',
    'lowercase_usernames' => true,
    'home' => '/',
    'prefix' => '',
    'domain' => null,
    'middleware' => ['web'],

    // SEC-07: login 5/min per email+IP; password reset 3/h is applied by
    // App\Http\Middleware\ThrottlePasswordResetLinks.
    'limiters' => [
        'login' => 'login',
        'two-factor' => 'two-factor',
    ],

    'views' => true,

    'features' => [
        Features::resetPasswords(),
        Features::updatePasswords(),
        Features::twoFactorAuthentication([
            'confirm' => true,
            'confirmPassword' => true,
        ]),
    ],
];
