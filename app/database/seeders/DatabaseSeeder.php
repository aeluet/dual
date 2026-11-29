<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Base data for every environment. DevSeeder (fake users) only in local.
     */
    public function run(): void
    {
        $this->call([
            RoleSeeder::class,
            AcademicYearSeeder::class,
            CycleSeeder::class,
            EvaluationCompetencySeeder::class,
        ]);

        if (app()->isLocal()) {
            $this->call(DevSeeder::class);
        }
    }
}
