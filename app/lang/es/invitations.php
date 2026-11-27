<?php

// E7 · student access (RF-AUT-02…07, SEC-27).
return [
    'nav' => [
        'student_access' => 'Acceso del alumnado',
    ],
    'too_many' => 'Has enviado 30 accesos en la última hora. Espera un poco y vuelve a intentarlo.',
    'state' => [
        'sent_on' => 'Enviado (:date)',
    ],
    'reasons' => [
        'no_email' => 'Falta email',
        'already_active' => 'El alumno ya tiene la cuenta activa',
        'email_taken' => 'Ese email ya pertenece a otra cuenta. Revisa el email del alumno.',
    ],
    'fields' => [
        'student' => 'Alumno/a',
        'email' => 'Email',
        'status' => 'Acceso',
    ],
    'button' => [
        'title' => 'Acceso del alumno',
        'status' => 'Estado',
        'send' => 'Enviar acceso al alumno',
        'resend' => 'Reenviar el acceso',
        'why_disabled' => 'Todavía no se puede enviar:',
        'not_possible' => 'No se puede enviar el acceso: :reasons',
        'sent' => 'Se ha enviado el acceso al alumno.',
        'resent' => 'Se ha reenviado el acceso. El enlace anterior ya no vale.',
    ],
    'confirm' => [
        'title' => 'Enviar acceso al alumno',
        'title_resend' => 'Reenviar el acceso',
        'body' => 'Se enviará a :name un enlace a :email para crear su contraseña. El enlace vale :days días y solo se puede usar una vez.',
        'resend_note' => 'El enlace enviado antes dejará de funcionar.',
    ],
    'bulk' => [
        'title' => 'Acceso del alumnado',
        'intro' => 'Aquí ves el estado del acceso de tus alumnos. El acceso de cada alumno también se puede enviar desde su ficha.',
        'action_title' => 'Envío masivo',
        'count' => '{0} Ningún alumno con la ficha completa está pendiente de recibir el acceso.|{1} Hay 1 alumno con la ficha completa, email y sin cuenta.|[2,*] Hay :count alumnos con la ficha completa, email y sin cuenta.',
        'send' => 'Enviar acceso a todos',
        'none' => 'No hay alumnos a los que enviar el acceso.',
        'confirm_title' => 'Enviar acceso a todos',
        'confirm_body' => '{1} Se enviará un enlace de acceso a 1 alumno. El enlace vale :days días.|[2,*] Se enviará un enlace de acceso a :count alumnos, cada uno a su email. Los enlaces valen :days días.',
        'result' => 'Accesos enviados: :sent.',
        'failed' => 'No se han podido enviar :count (revisa su email en la ficha).',
        'limited' => ':count quedan sin enviar por el límite de 30 por hora; vuelve a intentarlo más tarde.',
        'table_caption' => 'Mis alumnos y su acceso',
        'empty' => 'Todavía no tienes alumnos asignados. La administración asigna los tutores.',
    ],
    'privacy' => [
        'title' => 'Antes de activar tu cuenta: tus datos',
        'intro' => 'Esta aplicación la usa tu centro, CIFP Miguel Altuna LHII, para seguir tu formación DUAL en la empresa.',
        'items' => [
            'what' => 'Qué datos: tu nombre, tus estudios, la empresa, tu tutor/a y los documentos y valoraciones de la formación.',
            'who' => 'Quién los ve: tú, tu tutor/a del centro y la administración del centro. La empresa no entra en la aplicación.',
            'why' => 'Para qué: solo para el seguimiento y la evaluación de tu formación DUAL.',
            'how_long' => 'Cuánto tiempo: se borran :years años después de terminar el curso.',
            'minors' => 'Si tienes menos de 18 años: puedes enseñar este texto a tu familia. Tu familia y tú podéis pedir en secretaría ver, corregir o borrar tus datos.',
        ],
        'pending_dpo' => 'Texto provisional, pendiente de validar por el Delegado de Protección de Datos.',
    ],
    'dev' => [
        'title' => 'Vista previa de los componentes del expediente',
    ],
];
