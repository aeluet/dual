<?php

namespace Database\Seeders;

use App\Domain\Catalog\Enums\CycleLevel;
use Illuminate\Database\Seeder;

/**
 * DEV ONLY. The other cycles that appear in the anonymised fixtures, so that the
 * sample imports (E3/E4) resolve their cycles. Alias texts are copied verbatim from
 * ESPECIALIDAD (.xlsm) and Espezialitatea (.xls).
 *
 * The CODES ARE PROVISIONAL (not confirmed by the centre): the admin will create the
 * real cycles with the catalogue screens (E2).
 */
class FixtureCyclesSeeder extends Seeder
{
    public function run(): void
    {
        $cycles = [
            ['PPFM', 'Fabrikazio Mekanikoko Produkzioko Programazioa', CycleLevel::Cfgs, 'Programación De La Producción En Fabricac. Mecánic'],
            ['MEK', 'Mekatronika Industriala', CycleLevel::Cfgs, 'Mecatrónica Industrial'],
            ['ARI', 'Automatizazioa Eta Robotika Industriala', CycleLevel::Cfgs, 'Automatización Y Robótica Industrial'],
            ['MKZ', 'Mekanizazioa', CycleLevel::Cfgm, 'Mecanizado'],
            ['AF', 'Administrazioa Eta Finantzak', CycleLevel::Cfgs, 'Administración Y Finanzas'],
            ['FMD', 'Fabrikazio Mekanikoko Diseinua', CycleLevel::Cfgs, null],
            ['IEA', 'Instalazio Elektriko Eta Automatikoak', CycleLevel::Cfgm, null],
        ];

        foreach ($cycles as [$code, $nameEu, $level, $xlsmEs]) {
            $aliases = ['xls_eu' => $nameEu];
            if ($xlsmEs !== null) {
                $aliases['xlsm_es'] = $xlsmEs;
            }
            CycleSeeder::upsertCycle($code, $nameEu, $level, $aliases);
        }
    }
}
