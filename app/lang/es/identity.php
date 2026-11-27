<?php

return [
    'roles' => [
        'admin' => 'Administración',
        'tutor' => 'Tutor/a',
        'student' => 'Alumno/a',
    ],

    'staff' => [
        'title' => 'Personal',
        'invite_title' => 'Invitar a una persona administradora o tutora',
        'invite' => 'Enviar invitación',
        'invited' => 'Se ha enviado la invitación.',
        'resend' => 'Reenviar',
        'resent' => 'Se ha reenviado la invitación. El enlace anterior ya no vale.',
        'resend_confirm' => 'Se enviará una nueva invitación a :email y la anterior dejará de valer. ¿Continuar?',
        'confirm_title' => 'Enviar invitación',
        'confirm_body' => 'Se enviará un enlace de activación a :email. El enlace será válido durante 7 días.',
        'table_caption' => 'Personas administradoras y tutoras',
        'empty' => 'Todavía no hay personal.',
        'active' => 'Activa',
        'pending' => 'Pendiente de activar',
        'fields' => [
            'name' => 'Nombre y apellidos',
            'email' => 'Correo electrónico',
            'roles' => 'Roles',
            'status' => 'Estado',
        ],
    ],

    'invitation' => [
        'too_many' => 'Has enviado demasiadas invitaciones en una hora. Inténtalo más tarde.',
        'invalid' => [
            'token' => 'El enlace no es válido.',
            'used' => 'Este enlace ya se ha usado. Inicia sesión con tu contraseña.',
            'revoked' => 'Este enlace se ha anulado porque se envió otro. Usa el enlace del último mensaje.',
            'expired' => 'El enlace ha caducado. Pide otro a tu tutor/a o a la administración.',
        ],
        'accept' => [
            'title' => 'Activa tu cuenta',
            'intro' => 'Cuenta: :email. Elige una contraseña para activarla.',
            'submit' => 'Activar la cuenta',
            'done' => 'Tu cuenta está activa. Inicia sesión.',
            'invalid_title' => 'No se puede usar este enlace',
        ],
        'mail' => [
            'greeting' => '¡Hola!',
            'action' => 'Activar la cuenta',
            'expires' => 'El enlace es válido durante :days días y solo se puede usar una vez.',
            'ignore' => 'Si no esperabas este mensaje, no hagas nada.',
            'staff' => [
                'subject' => 'Miguel Altuna DUAL: activa tu cuenta',
                'intro' => 'Te hemos creado una cuenta en la aplicación de seguimiento DUAL del centro.',
            ],
            'student' => [
                'subject' => 'Miguel Altuna DUAL: tu acceso',
                'intro' => 'Tu tutor/a te ha enviado el acceso a la aplicación de seguimiento DUAL.',
            ],
        ],
    ],
];
