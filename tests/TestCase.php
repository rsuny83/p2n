<?php

namespace Tests;

use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /**
     * The seeder run by RefreshDatabase before the tests.
     *
     * @var class-string
     */
    protected $seeder = RolesAndPermissionsSeeder::class;
}
