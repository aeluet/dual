<?php

// Shared catalogue vocabulary (E1). E2 adds its screen texts here.
return [
    'levels' => ['CFGM' => 'Erdi-maila (CFGM)', 'CFGS' => 'Goi-maila (CFGS)'],
    'alias_sources' => [
        'xlsm_es' => 'Espedienteen Excela (gaztelaniaz)',
        'xls_eu' => 'Egutegiaren Excela (euskaraz)',
        'ie_file' => 'IE fitxategiaren izena',
    ],
    'tutor_cycle_origins' => ['auto' => 'Automatikoa', 'manual' => 'Eskuzkoa'],

    // E2 · catalogue screens
    'nav' => ['catalog' => 'Katalogoa', 'my_catalog' => 'Nire IEak'],
    'active' => 'Aktibo',
    'inactive' => 'Desaktibatuta',
    'edit' => 'Editatu',
    'activate' => 'Aktibatu',
    'deactivate' => 'Desaktibatu',
    'activated' => 'Aktibatuta.',
    'deactivated' => 'Desaktibatuta. Ez da ezabatzen: lehendik erabiltzen duten planak ez dira aldatzen.',
    'saved' => 'Aldaketak gorde dira.',
    'module_number' => 'MOD :number',
    'outcome_number' => 'MOD :module · IE :number',
    'outcome_short' => 'IE :number',

    'cycles' => [
        'title' => 'Zikloak eta ikaskuntza-emaitzak',
        'intro_admin' => 'Ikastetxeko zikloak, Exceletako baliokidetzak eta modulu eta IE katalogoa. Zikloak ez dira ezabatzen: desaktibatu egiten dira.',
        'intro_tutor' => 'Zure zikloetako modulu eta IE katalogoa. Esleituta dituzun zikloak bakarrik ikusten dituzu.',
        'new' => 'Ziklo berria',
        'edit_title' => 'Editatu zikloa',
        'caption' => 'Zikloak',
        'open' => 'Ikusi katalogoa',
        'saved' => 'Zikloa gorde da.',
        'counts' => ':modules modulu · :outcomes IE · :aliases baliokidetza',
        'empty_admin' => 'Oraindik ez dago ziklorik. Sortu lehena «Ziklo berria» botoiarekin.',
        'empty_tutor' => 'Oraindik ez duzu ziklorik esleituta. Administratzaileak esleitzen ditu «Esleipena» atalean.',
        'fields' => [
            'code' => 'Kodea',
            'code_hint' => 'Hizkiak eta zenbakiak, hutsunerik gabe (adib., WAG). IE_Ziklo_<KODEA>.xlsx fitxategian agertzen dena.',
            'name_eu' => 'Izena (euskaraz)',
            'level' => 'Maila',
            'active' => 'Ziklo aktiboa',
            'content' => 'Edukia',
            'status' => 'Egoera',
            'actions' => 'Ekintzak',
        ],
    ],

    'show' => [
        'title' => 'Katalogoa',
        'intro' => 'Zikloaren moduluak eta ikaskuntza-emaitzak (IE). Euskaraz bakarrik daude. Desagertzen dena desaktibatu egiten da, ez da inoiz ezabatzen.',
        'tutor_notice' => 'Egiten dituzun aldaketak emailez jakinaraziko zaizkie zikloko gainerako tutoreei eta administratzaileari.',
        'modules' => 'Moduluak (:count)',
        'empty' => 'Ziklo honek ez du modulurik oraindik. Inportatu IE Excela edo gehitu eskuz.',
        'new_module' => 'Gehitu modulua',
        'new_outcome' => 'Gehitu IEa',
        'form' => [
            'module_new' => 'Modulu berria',
            'module_edit' => 'Editatu modulua',
            'outcome_new' => 'IE berria',
            'outcome_edit' => 'Editatu IEa',
        ],
    ],

    'fields' => [
        'number' => 'Zenbakia',
        'module_name' => 'Moduluaren izena',
        'outcome_text' => 'IEaren testua',
        'basque_only' => 'Euskaraz (katalogoko testuak euskaraz bakarrik daude).',
        'active' => 'Aktibo',
    ],

    'aliases' => [
        'title' => 'Exceletako baliokidetzak',
        'intro' => 'Zikloa inportatutako fitxategietan zein izenekin agertzen den. Maiuskulak, azentuak eta ikurrak kontuan hartu gabe alderatzen dira.',
        'empty' => 'Ziklo honek ez du baliokidetzarik oraindik.',
        'add' => 'Gehitu baliokidetza',
        'added' => 'Baliokidetza gehitu da.',
        'removed' => 'Baliokidetza ezabatu da.',
        'taken' => 'Izen hori beste ziklo bati dagokio jada.',
        'remove_confirm' => '":alias" baliokidetza ezabatu? Izen hori duten hurrengo inportazioek errorea emango dute.',
        'fields' => [
            'alias' => 'Izena Excelean',
            'alias_hint' => 'Kopiatu fitxategian dagoen bezala (adib., «Desarrollo De Aplicaciones Web»).',
            'source' => 'Zein fitxategitan agertzen den',
        ],
    ],

    'import' => [
        'title' => 'Inportatu IEak (Excel)',
        'help' => 'IE_Ziklo_<KODEA>.xlsx fitxategia: A zutabea bakarrik irakurtzen da («MOD n_…» eta «IE n. …» lerroak). Aurrebista ikusiko duzu: berria, aldatua eta desagertzen dena.',
        'cycle' => 'Zikloa',
        'cycle_hint' => 'Fitxategiaren izenetik ateratzen da IE_Ziklo_<KODEA>.xlsx bada.',
        'cycle_placeholder' => 'Aukeratu zikloa…',
        'deduced' => 'Zikloa fitxategiaren izenetik atera da. Egiaztatu.',
        'facts' => 'Fitxategiak :modules modulu eta :outcomes IE ditu.',
        'reactivated' => 'Desaktibatuta zegoen eta berriro aktibatuko da.',
        'before' => 'Lehen:',
        'errors' => [
            'outcome_without_module' => 'IEa lehen moduluaren aurretik: «MOD n_…» lerroa falta da gainean.',
            'duplicate_module' => ':number. modulua errepikatuta dago (:row. errenkadan dago jada).',
            'duplicate_outcome' => ':number. IEa errepikatuta dago modulu honetan (:row. errenkadan dago jada).',
        ],
    ],

    'notification' => [
        'subject' => 'DUAL: aldaketak :cycle zikloaren IE katalogoan',
        'changes' => [
            'import' => ':actor erabiltzaileak :cycle zikloaren IE katalogoa inportatu du (:count aldaketa).',
            'module' => ':actor erabiltzaileak :cycle zikloaren katalogoko modulu bat aldatu du.',
            'outcome' => ':actor erabiltzaileak :cycle zikloaren katalogoko IE bat aldatu du.',
        ],
        'action' => 'Ikusi katalogoa',
        'footer' => 'Ohar hau jasotzen duzu ziklo honetako tutorea edo administratzailea zarelako.',
    ],
];
