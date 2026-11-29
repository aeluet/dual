<?php

// E16 · bulk Excel exports (ADR-0021).
return [
    'nav' => [
        'exports' => 'Esportazioak',
    ],

    'title' => 'Esportazioak',
    'intro' => 'Fitxategiak atzeko planoan sortzen dira, prest daudenean mezu bat jasoko duzu, eta :hours orduren buruan ezabatzen dira. Zuk bakarrik deskarga ditzakezu. Ez dute NANik ez telefonorik.',
    'new_title' => 'Esportazio berria',
    'year' => 'Ikasturtea',
    'all_years' => 'Ikasturte guztiak',
    'request' => 'Sortu Excela',
    'requested' => '«:kind» sortzen ari da. Prest dagoenean mezu bat bidaliko dizugu.',
    'queued_list' => 'Zerrendak :count espediente ditu: atzeko planoan sortuko da eta mezu bat bidaliko dizugu. «Esportazioak» atalean aurkituko duzu.',
    'list_hint' => 'Espedienteen zerrenda beste iragazki batzuekin (zikloa, tutorea, egoera…) esportatzeko, erabili ikasleen zerrendako «Esportatu Excelera».',
    'mine_title' => 'Nire esportazioak',
    'empty' => 'Oraindik ez duzu esportaziorik eskatu.',
    'requested_at' => 'Eskatua: :date',
    'expires_at' => 'eskuragarri :date arte',
    'rows' => '{0} errenkadarik ez|{1} errenkada 1|[2,*] :count errenkada',
    'download' => 'Deskargatu',
    'no_tutor' => 'Tutorerik gabe',

    'kinds' => [
        'placements' => 'Espedienteen zerrenda',
        'tutor_workload' => 'Tutore bakoitzaren karga',
        'cycle_status' => 'Egoera ziklo bakoitzeko',
    ],

    'descriptions' => [
        'placements' => 'Ikasturteko espediente guztiak: ikaslea, zikloa, enpresa, modalitatea, datak, egoera eta tutorea.',
        'tutor_workload' => 'Tutore bakoitzeko: bere zikloak, espedienteak egoeraren eta modalitatearen arabera, eta egiteko eta epez kanpoko zereginak.',
        'cycle_status' => 'Ziklo bakoitzeko: zereginak, jarraipenak eta azken ebaluazioak egoeraren arabera (zenbaketak bakarrik).',
    ],

    'statuses' => [
        'pending' => 'Sortzen',
        'ready' => 'Prest',
        'failed' => 'Huts egin du',
        'expired' => 'Iraungita',
    ],

    'columns' => [
        'tutor' => 'Tutorea',
        'cycles' => 'Zikloak',
        'cycle' => 'Zikloa',
        'cycle_name' => 'Zikloaren izena',
        'placements' => 'Espedienteak',
        'pendiente_inicio' => 'Hasteko zain',
        'plan_pendiente' => 'Plana egiteko',
        'en_curso' => 'Martxan',
        'evaluacion_pendiente' => 'Ebaluazioa egiteko',
        'cerrado' => 'Itxiak',
        'baja' => 'Bajak',
        'orokorra' => 'Orokorra',
        'intentsiboa' => 'Intentsiboa',
        'tasks_pending' => 'Egiteko zereginak',
        'tasks_overdue' => 'Epez kanpoko zereginak',
        'tasks_done' => 'Egindako zereginak',
        'follow_ups_pending' => 'Egiteko jarraipenak',
        'follow_ups_open' => 'Jarraipen irekiak',
        'follow_ups_closed' => 'Jarraipen itxiak',
        'evaluations_none' => 'Ebaluaziorik gabe',
        'evaluations_draft' => 'Ebaluazioa zirriborroan',
        'evaluations_completed' => 'Ebaluazioa osatuta',
        'evaluations_closed' => 'Ebaluazioa itxita',
    ],

    'mail' => [
        'subject' => 'Miguel Altuna DUAL: «:kind» esportazioa prest dago',
        'greeting' => 'Kaixo!',
        'line' => '«:kind» esportazioa prest dago. :date arte deskarga dezakezu.',
        'action' => 'Ireki esportazioak',
        'footer' => 'Segurtasunagatik, fitxategia ez doa erantsita: deskargatu aplikaziotik.',
    ],
];
