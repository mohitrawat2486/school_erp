<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class ExistingDataSeeder extends Seeder
{
    public function run(): void
    {
        $path = database_path('seeders/data/existing-data.json');
        if (! is_file($path)) {
            throw new RuntimeException('Seed snapshot missing. Run php artisan db:export-seed on the source database first.');
        }
        $data = json_decode(file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
        $connection = DB::connection();
        $schema = $connection->getSchemaBuilder();

        // Refuse to merge snapshots: preserved IDs could otherwise link unrelated records.
        foreach ($data as $table => $rows) {
            if (! $schema->hasTable($table)) {
                throw new RuntimeException("Missing table {$table}. Run migrations first.");
            }
            if ($connection->table($table)->exists()) {
                throw new RuntimeException("Table {$table} is not empty. Restore seed data only into a fresh database.");
            }
        }

        $schema->withoutForeignKeyConstraints(function () use ($connection, $data) {
            $connection->transaction(function () use ($connection, $data) {
                foreach ($data as $table => $rows) {
                    foreach (array_chunk($rows, 100) as $chunk) {
                        $connection->table($table)->insert($chunk);
                    }
                }
            });
        });
    }
}
