<?php

namespace Tests;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    use RefreshDatabase;

    protected function seedDatabase(): void
    {
        $this->seed(\Database\Seeders\EnterpriseMasterSeeder::class);
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedDatabase();
    }
}
