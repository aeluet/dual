<?php

use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/*
| Unit and Arch tests boot the framework (config, translator) but do not touch the DB.
| Feature and Authorization tests refresh the database and seed the roles for every test.
*/
pest()->extend(TestCase::class)->in('Unit', 'Arch');
pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->beforeEach(fn () => $this->seed(RoleSeeder::class))
    ->in('Feature', 'Authorization');
