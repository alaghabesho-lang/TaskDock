<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class CreatedByMigrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_created_by_migration_can_be_rolled_back_and_reapplied(): void
    {
        $this->assertTrue(Schema::hasColumn('tasks', 'created_by'));

        $migration = require database_path(
            'migrations/2026_08_18_010315_add_created_by_to_tasks_table.php'
        );

        $migration->down();
        $this->assertFalse(Schema::hasColumn('tasks', 'created_by'));

        $migration->up();
        $this->assertTrue(Schema::hasColumn('tasks', 'created_by'));
    }
}
