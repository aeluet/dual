<?php

// Error pages (resources/views/errors/minimal.blade.php). E10: CSP-safe and translated.
return [
    'code' => 'Error :code',
    'back_home' => 'Volver al inicio',
    'default' => ['title' => 'Algo ha fallado', 'body' => 'No se ha podido completar la petición. Vuelve a intentarlo dentro de un rato.'],
    '401' => ['title' => 'Inicia sesión', 'body' => 'Necesitas iniciar sesión para ver esta página.'],
    '403' => ['title' => 'No tienes permiso', 'body' => 'Tu usuario no puede ver esta página. Si crees que es un error, habla con la administración.'],
    '404' => ['title' => 'No se ha encontrado la página', 'body' => 'La dirección no existe o no tienes acceso a ese contenido.'],
    '419' => ['title' => 'La página ha caducado', 'body' => 'Ha pasado demasiado tiempo. Recarga la página y vuelve a intentarlo.'],
    '429' => ['title' => 'Demasiados intentos', 'body' => 'Espera un minuto antes de volver a intentarlo.'],
    '500' => ['title' => 'Error del servidor', 'body' => 'Ha ocurrido un error inesperado. Ya lo hemos registrado; vuelve a intentarlo más tarde.'],
    '503' => ['title' => 'En mantenimiento', 'body' => 'La aplicación no está disponible ahora mismo. Vuelve a intentarlo en unos minutos.'],
];
