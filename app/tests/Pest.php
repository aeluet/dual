<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/*
| Unit tests boot the framework (config, translator) but do not touch the DB.
| Feature and Authorization tests refresh the database for every test.
*/
pest()->extend(TestCase::class)->in('Unit', 'Arch');
pest()->extend(TestCase::class)->use(RefreshDatabase::class)->in('Feature', 'Authorization');
