<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * One-step setup / repair:  php artisan aesss:setup   (or double-click setup.bat)
 *  1. creates the MySQL database named in .env (DB_DATABASE, e.g. AESSS) if it does not exist;
 *  2. runs every migration that has not run yet (adds missing tables and columns, keeps your data);
 *  3. seeds the NGO staff account, the AAC picture cards, the M-CHAT-R questions and a few therapists
 *     (skipped if they already exist);
 *  4. links storage for uploaded picture cards and clears cached views/config.
 * Run it again after copying in a new version of the code.
 */
class SetupDatabase extends Command
{
    protected $signature = 'aesss:setup';
    protected $description = 'Create the AESSS database if needed, run migrations and seed the required data';

    public function handle(): int
    {
        $connection = config('database.default');
        $cfg = config("database.connections.{$connection}");

        if (in_array($cfg['driver'] ?? '', ['mysql', 'mariadb'], true)) {
            $name = (string) $cfg['database'];
            $this->info("1/4  Database: {$name} on {$cfg['host']}:{$cfg['port']}");
            try {
                $pdo = new \PDO("mysql:host={$cfg['host']};port={$cfg['port']}", (string) $cfg['username'], (string) $cfg['password']);
                $pdo->exec('CREATE DATABASE IF NOT EXISTS `' . str_replace('`', '', $name) . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
                DB::purge($connection);
            } catch (\Throwable $e) {
                $this->error('Cannot connect to MySQL: ' . $e->getMessage());
                $this->line('Check that MySQL is running (Laragon: Start All) and that DB_HOST, DB_PORT, DB_USERNAME and DB_PASSWORD in .env are correct.');

                return self::FAILURE;
            }
        } else {
            $this->info("1/4  Database connection: {$connection}");
        }

        $this->info('2/4  Running migrations (existing data is kept)...');
        $this->call('migrate', ['--force' => true]);

        $this->info('3/4  Adding the required data (NGO staff account, picture cards, therapists)...');
        $this->call('db:seed', ['--force' => true]);

        $this->info('4/4  Linking storage and clearing caches...');
        if (! file_exists(public_path('storage'))) {
            $this->callSilently('storage:link');
        }
        $this->callSilently('optimize:clear');

        $this->newLine();
        $this->info('AESSS is ready. Start it with:  php artisan serve   and open http://127.0.0.1:8000');
        $this->line('NGO staff login: ' . env('SEED_NGO_EMAIL', 'ngo.staff@aesss.test') . ' / ' . env('SEED_NGO_PASSWORD', 'ChangeMe123') . '  (choose "NGO Staff" on the login page)');

        return self::SUCCESS;
    }
}
