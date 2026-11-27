<?php

// E4 · listado_informePracticasEspecSinObs-*.xls inportazioa (spec §7.2).
return [
    'errors' => [
        'no_student' => 'Ikaslerik gabeko aldi-errenkada: bloke berean ez dago aurretik ikaslerik.',
        'no_header' => 'Datu-errenkada blokearen "Ikaslea" goiburuaren aurretik.',
        'invalid_date' => ':column zutabeko data (":value") ez da zuzena.',
        'invalid_time' => '":value" ordua ez da zuzena.',
        'missing_dates' => 'Aldiaren hasiera- edo amaiera-data falta da.',
        'dates_inverted' => 'Aldiaren amaiera-data hasierakoa baino lehenagokoa da.',
        'unknown_cycle' => '":name" espezialitateak ez du baliokidetzarik. Sortu baliokidetza ziklo zuzenarekin errenkada honetan.',
    ],
    'warnings' => [
        'ambiguous' => ':count espediente daude izen, enpresa eta ziklo berarekin. Aukeratu zuzena eskuz.',
        'company_mismatch' => 'Izena bat dator, baina enpresa ez. Egiaztatu ikasle bera dela parekatu aurretik.',
        'no_match' => 'Ez da izen, enpresa eta ziklo hauekin espedienterik aurkitu. Aukeratu bat eskuz edo baztertu errenkada.',
        'same_placement' => 'Fitxategiko beste errenkada bat espediente berera doa. Aukeratu eskuz zein dagokion.',
    ],
    'weekdays' => ['L' => 'Al', 'M' => 'Ar', 'X' => 'Az', 'J' => 'Og', 'V' => 'Or', 'S' => 'La', 'D' => 'Ig'],
    'preview' => [
        'c17' => 'Zerrenda honek ez du NANik: aldiak izenaren, enpresaren eta zikloaren arabera parekatzen dira. Bikote bakarra bakarrik onartzen da; gainerakoak zain geratzen dira. Ahal baduzu, eskatu Sailari NANa duen zerrenda.',
        'facts' => ':year ikasturtea · :blocks bloke (:empty hutsik) · :periods aldi.',
        'no_student' => '(ikaslerik gabe)',
        'periods' => '{1} aldi :count|[0,*] :count aldi',
        'rotating' => 'txandak',
        'hours' => ':day h/egun · :total h',
        'matched_to' => 'Espedientea: :name (:company)',
        'choose' => 'Dagokion espedientea',
        'choose_placeholder' => 'Aukeratu espedientea…',
        'no_options' => 'Ikasturte honetan ez dago ziklo honetako espedienterik. Inportatu lehenik espedienteak.',
    ],
];
