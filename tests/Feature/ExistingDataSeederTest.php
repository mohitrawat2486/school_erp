<?php

namespace Tests\Feature;

use Database\Seeders\ExistingDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use RuntimeException;
use Tests\TestCase;

class ExistingDataSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_snapshot_preserves_ids_and_refuses_to_overwrite_existing_data(): void
    {
        $original = $this->app->databasePath();
        $temporary = sys_get_temp_dir().'/erp-seed-test-'.bin2hex(random_bytes(8));
        File::ensureDirectoryExists($temporary.'/seeders/data');
        File::put($temporary.'/seeders/data/existing-data.json', json_encode([
            'schools' => [['id' => 901, 'code' => 'SNAPSHOT', 'name' => 'Snapshot School', 'timezone' => 'Asia/Kolkata', 'is_active' => 1]],
        ], JSON_THROW_ON_ERROR));
        $this->app->useDatabasePath($temporary);
        try {
            $this->seed(ExistingDataSeeder::class);
            $this->assertDatabaseHas('schools', ['id' => 901, 'code' => 'SNAPSHOT']);
            try {
                $this->seed(ExistingDataSeeder::class);
                $this->fail('Nonempty tables must be rejected.');
            } catch (RuntimeException $exception) {
                $this->assertStringContainsString('is not empty', $exception->getMessage());
            }
            $this->assertSame(1, DB::table('schools')->count());
        } finally {
            $this->app->useDatabasePath($original);
            File::deleteDirectory($temporary);
        }
    }
}
