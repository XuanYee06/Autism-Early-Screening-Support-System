<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Copies the data of an old SQLite database file into the MySQL database set in .env.
 *
 * 1. Set DB_CONNECTION=mysql (and the DB_* values) in .env, then run `php artisan migrate`.
 * 2. Run `php artisan aesss:import-sqlite` (or give the path to the .sqlite file).
 *
 * The SQLite file is only read, never changed. A table that already has rows in MySQL is
 * skipped unless --force is used, so running it twice cannot create duplicates.
 */
class ImportSqliteData extends Command
{
    protected $signature = 'aesss:import-sqlite
                            {path? : The .sqlite file (default: database/database.sqlite)}
                            {--force : Replace the rows of tables that already have data in MySQL}';

    protected $description = 'Copy the data from a SQLite file into the MySQL database set in .env';

    /** Rebuilt by the system itself, so they are not copied. */
    private const SKIP = ['migrations', 'sessions', 'cache', 'cache_locks', 'jobs', 'job_batches', 'failed_jobs'];

    public function handle(): int
    {
        $path = $this->argument('path') ?: database_path('database.sqlite');

        if (config('database.default') === 'sqlite') {
            $this->error('.env still uses SQLite. Set DB_CONNECTION=mysql (and the DB_* lines), run "php artisan config:clear" and "php artisan migrate", then run this again.');

            return self::FAILURE;
        }
        if (! is_file($path) || filesize($path) === 0) {
            $this->error("SQLite file not found or empty: {$path}");

            return self::FAILURE;
        }

        config(['database.connections.import_source' => [
            'driver' => 'sqlite', 'database' => $path, 'prefix' => '', 'foreign_key_constraints' => false,
        ]]);
        $src = DB::connection('import_source');
        $dst = DB::connection();

        $this->info("Copying from {$path} into MySQL database '" . $dst->getDatabaseName() . "'");

        $tables = collect($src->select("select name from sqlite_master where type = 'table' and name not like 'sqlite_%' order by name"))
            ->pluck('name');

        $dst->statement('SET FOREIGN_KEY_CHECKS=0');
        $copied = 0;
        $problems = 0;

        foreach ($tables as $table) {
            if (in_array($table, self::SKIP, true)) {
                continue;
            }
            if (! Schema::hasTable($table)) {
                $this->warn("  {$table}: not in MySQL, skipped (run php artisan migrate first)");

                continue;
            }

            $srcCols = array_map(fn ($c) => $c->name, $src->select('pragma table_info("' . $table . '")'));
            $cols = array_values(array_intersect($srcCols, Schema::getColumnListing($table)));
            $existing = $dst->table($table)->count();

            if ($existing > 0 && ! $this->option('force')) {
                $this->line("  {$table}: already has {$existing} rows in MySQL, skipped (use --force to replace)");

                continue;
            }

            try {
                $dst->transaction(function () use ($src, $dst, $table, $cols, $existing, &$copied) {
                    if ($existing > 0) {
                        $dst->table($table)->delete();
                    }
                    $batch = [];
                    $n = 0;
                    foreach ($src->table($table)->select($cols)->cursor() as $row) {
                        $batch[] = (array) $row;
                        $n++;
                        if (count($batch) === 200) {
                            $dst->table($table)->insert($batch);
                            $batch = [];
                        }
                    }
                    if ($batch) {
                        $dst->table($table)->insert($batch);
                    }
                    $copied += $n;
                    $this->info("  {$table}: {$n} rows copied");
                });
            } catch (\Throwable $e) {
                $problems++;
                $this->error("  {$table}: FAILED, nothing copied for this table. " . \Illuminate\Support\Str::limit($e->getMessage(), 220));
            }
        }

        $dst->statement('SET FOREIGN_KEY_CHECKS=1');
        $this->newLine();
        $this->info("Done: {$copied} rows copied" . ($problems ? ", {$problems} table(s) failed (see above)." : '.'));
        $this->line('Uploaded files (custom picture cards, photos) are not in the database: copy storage/app/public from the old project if you have any.');

        return $problems ? self::FAILURE : self::SUCCESS;
    }
}
