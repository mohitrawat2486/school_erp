<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

class ExportSeedData extends Command
{
    protected $signature = 'db:export-seed';

    protected $description = 'Snapshot existing application data for seeding a fresh database';

    public function handle(): int
    {
        $connection = DB::connection();
        $schema = $connection->getSchemaBuilder();
        $excluded = ['migrations', 'cache', 'cache_locks', 'sessions', 'jobs', 'job_batches', 'failed_jobs', 'password_reset_tokens'];
        $tables = array_values(array_diff($schema->getTableListing(schema: $connection->getDatabaseName(), schemaQualified: false), $excluded));
        sort($tables);
        $data = $connection->transaction(function () use ($tables, $schema, $connection) {
            $data = [];
            foreach ($tables as $table) {
                $columns = collect($schema->getColumns($table))
                    ->reject(fn (array $column) => ! empty($column['generation']))
                    ->pluck('name')->all();
                $data[$table] = $connection->table($table)->select($columns)->get()->map(fn ($row) => (array) $row)->all();
            }

            return $data;
        });
        $path = database_path('seeders/data/existing-data.json');
        File::ensureDirectoryExists(dirname($path));
        File::put($path, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR).PHP_EOL);
        $this->info('Exported '.array_sum(array_map('count', $data)).' rows from '.count($data).' tables to '.$path);

        return self::SUCCESS;
    }
}
