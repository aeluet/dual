<?php

namespace Database\Factories;

use App\Domain\Imports\Enums\ImportRowAction;
use App\Domain\Imports\Enums\ImportRowStatus;
use App\Domain\Imports\Models\ImportRow;
use App\Domain\Imports\Models\ImportRun;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ImportRow>
 */
class ImportRowFactory extends Factory
{
    protected $model = ImportRow::class;

    public function definition(): array
    {
        return [
            'import_run_id' => ImportRun::factory(),
            'row_no' => fake()->unique()->numberBetween(2, 100000),
            'action' => ImportRowAction::Create,
            'status' => ImportRowStatus::Pending,
            'payload' => [],
        ];
    }
}
