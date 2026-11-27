<?php

namespace Database\Seeders;

use App\Domain\Catalog\Enums\AliasSource;
use App\Domain\Catalog\Enums\CycleLevel;
use App\Domain\Catalog\Models\Cycle;
use App\Domain\Catalog\Models\CycleAlias;
use App\Domain\Shared\Normalizers\CycleName;
use Illuminate\Database\Seeder;

/**
 * WAG (Web Aplikazioen Garapena) and its aliases (RF-IMP-10, RF-CAT-01).
 * Texts taken from the fixtures:
 *  - xls_eu: "Espezialitatea: Web Aplikazioen Garapena - Loe (Epealdi arrunta)" in listado_informePracticasEspecSinObs-Motza.xls
 *  - ie_file: IE_Ziklo_WAG.xlsx
 *  - xlsm_es: WAG does not appear in datosAlumnos-motza.xlsm; "Desarrollo De Aplicaciones Web" is the
 *    official Spanish title written in the same Title Case style as the other ESPECIALIDAD values. To confirm
 *    with a real export.
 */
class CycleSeeder extends Seeder
{
    /**
     * @param  array<string, string>  $aliases  source => raw text
     */
    public static function upsertCycle(string $code, string $nameEu, CycleLevel $level, array $aliases): Cycle
    {
        $cycle = Cycle::query()->updateOrCreate(['code' => $code], ['name_eu' => $nameEu, 'level' => $level, 'active' => true]);

        foreach ($aliases as $source => $raw) {
            CycleAlias::query()->updateOrCreate(
                ['alias' => CycleName::normalize($raw)],
                ['cycle_id' => $cycle->id, 'source' => AliasSource::from($source)],
            );
        }

        return $cycle;
    }

    public function run(): void
    {
        self::upsertCycle('WAG', 'Web Aplikazioen Garapena', CycleLevel::Cfgs, [
            'xlsm_es' => 'Desarrollo De Aplicaciones Web',
            'xls_eu' => 'Web Aplikazioen Garapena',
            'ie_file' => 'WAG',
        ]);
    }
}
