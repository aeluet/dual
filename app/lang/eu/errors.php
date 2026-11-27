<?php

// Errore-orriak (resources/views/errors/minimal.blade.php). E10: CSPrekin bateragarriak eta itzulita.
return [
    'code' => ':code errorea',
    'back_home' => 'Itzuli hasierara',
    'default' => ['title' => 'Zerbaitek huts egin du', 'body' => 'Ezin izan da eskaera osatu. Saiatu berriro geroago.'],
    '401' => ['title' => 'Hasi saioa', 'body' => 'Saioa hasi behar duzu orri hau ikusteko.'],
    '403' => ['title' => 'Ez duzu baimenik', 'body' => 'Zure erabiltzaileak ezin du orri hau ikusi. Akatsa dela uste baduzu, hitz egin administrazioarekin.'],
    '404' => ['title' => 'Ez da orria aurkitu', 'body' => 'Helbidea ez dago edo ez duzu eduki horretarako sarbiderik.'],
    '419' => ['title' => 'Orria iraungi da', 'body' => 'Denbora gehiegi igaro da. Kargatu berriro orria eta saiatu berriro.'],
    '429' => ['title' => 'Saiakera gehiegi', 'body' => 'Itxaron minutu bat berriro saiatu aurretik.'],
    '500' => ['title' => 'Zerbitzariaren errorea', 'body' => 'Ustekabeko errore bat gertatu da. Erregistratu dugu; saiatu berriro geroago.'],
    '503' => ['title' => 'Mantentze-lanetan', 'body' => 'Aplikazioa ez dago erabilgarri une honetan. Saiatu berriro minutu batzuk barru.'],
];
