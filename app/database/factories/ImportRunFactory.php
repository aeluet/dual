<?php

namespace Database\Factories;

use App\Domain\Imports\Enums\ImportKind;
use App\Domain\Imports\Enums\ImportRunStatus;
use App\Domain\Imports\Models\ImportRun;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ImportRun>
 */
class ImportRunFactory extends Factory
{
    protected $model = ImportRun::class;

    public function definition(): array
    {
        return [
            'kind' => ImportKind::Placements,
            'user_id' => User::factory()->admin(),
            'original_name' => 'datosAlumnos-test.xlsm',
            'status' => ImportRunStatus::Parsed,
            'summary' => [],
        ];
    }
}
