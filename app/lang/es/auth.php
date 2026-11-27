<?php

return [
    'failed' => 'Estas credenciales no coinciden con nuestros registros.',
    'password' => 'La contraseña no es correcta.',
    'throttle' => 'Demasiados intentos. Vuelve a intentarlo en :seconds segundos.',
    'inactive' => 'Esta cuenta no está activa. Contacta con la administración.',
    'password_mismatch' => 'La contraseña no coincide con tu contraseña actual.',
    'password_hint' => 'Mínimo :min caracteres. Puedes usar una frase; se puede pegar y usar un gestor de contraseñas.',
    'back_to_login' => 'Volver a iniciar sesión',
    'logout' => 'Salir',

    'fields' => [
        'email' => 'Correo electrónico',
        'password' => 'Contraseña',
        'new_password' => 'Nueva contraseña',
        'password_confirmation' => 'Repite la contraseña',
    ],

    'login' => [
        'title' => 'Iniciar sesión',
        'remember' => 'Recordarme en este dispositivo',
        'submit' => 'Iniciar sesión',
        'forgot' => '¿Has olvidado la contraseña?',
    ],

    'forgot' => [
        'title' => 'Restablecer contraseña',
        'intro' => 'Escribe tu correo electrónico y te enviaremos un enlace para crear una contraseña nueva.',
        'submit' => 'Enviar enlace',
    ],

    'reset' => [
        'title' => 'Nueva contraseña',
        'submit' => 'Guardar contraseña',
    ],

    'confirm' => [
        'title' => 'Confirma la contraseña',
        'intro' => 'Esta acción está protegida. Escribe tu contraseña para continuar.',
        'submit' => 'Confirmar',
    ],

    'two_factor' => [
        'required' => 'Las personas administradoras deben activar la verificación en dos pasos para usar la aplicación.',
        'setup_title' => 'Verificación en dos pasos',
        'setup_intro' => 'Usarás una aplicación de autenticación (por ejemplo, Google Authenticator o FreeOTP) para generar un código al iniciar sesión.',
        'enable' => 'Activar la verificación en dos pasos',
        'step_scan' => 'Escanea el código QR con la aplicación de autenticación o escribe la clave de configuración.',
        'step_code' => 'Escribe el código de 6 dígitos que genera la aplicación.',
        'qr_alt' => 'Código QR para configurar la verificación en dos pasos',
        'setup_key' => 'Clave de configuración',
        'code' => 'Código de verificación',
        'confirm' => 'Confirmar y activar',
        'active' => 'Verificación en dos pasos activa',
        'recovery_title' => 'Códigos de recuperación',
        'recovery_intro' => 'Guarda estos códigos en un lugar seguro. Cada uno sirve una vez si pierdes el móvil.',
        'regenerate' => 'Generar códigos nuevos',
        'disable' => 'Desactivar',
        'continue' => 'Continuar',
        'challenge_title' => 'Código de verificación',
        'challenge_intro' => 'Escribe el código que genera tu aplicación de autenticación.',
        'use_recovery' => 'Usar un código de recuperación',
        'recovery_code' => 'Código de recuperación',
        'verify' => 'Verificar',
    ],
];
