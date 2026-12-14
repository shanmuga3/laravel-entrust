<?php

/**
 * This file is part of Laravel Entrust,
 * Handle Role-based Permissions for Laravel.
 *
 * @license     MIT
 * @package     Shanmuga\LaravelEntrust
 * @category    Commands
 * @author      Shanmugarajan
 */

declare(strict_types=1);

namespace Shanmuga\LaravelEntrust\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Config;

class MakeMigrationCommand extends Command
{
    /**
     * The console command name.
     *
     * @var string
     */
    protected $name = 'laravel-entrust:migration';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Creates a migration following the Laravel Entrust specifications.';

    /**
     * Suffix of the migration name.
     */
    protected string $migrationSuffix = 'entrust_setup_tables';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $keyType = Config::get('entrust.user_key_type', 'bigint');
        if (! in_array($keyType, ['bigint', 'uuid', 'ulid'], true)) {
            $this->error("The entrust.user_key_type setting must be bigint, uuid or ulid, not \"{$keyType}\".");

            return self::FAILURE;
        }

        $this->info('Laravel Entrust Migration Creation.');
        $this->comment($this->generateMigrationMessage());

        $existingMigrations = $this->alreadyExistingMigrations();
        $defaultAnswer = true;

        if ($existingMigrations) {
            $this->warn($this->getExistingMigrationsWarning($existingMigrations));
            $defaultAnswer = false;
        }

        if (! $this->confirm('Proceed with the migration creation?', $defaultAnswer)) {
            return self::SUCCESS;
        }

        if ($this->createMigration()) {
            $this->info('Migration created successfully.');

            return self::SUCCESS;
        }

        $this->error(
            "Couldn't create migration.\n".
            'Check the write permissions within the database/migrations directory.'
        );

        return self::FAILURE;
    }

    /**
     * Create the migration.
     */
    protected function createMigration(): bool
    {
        $migrationPath = $this->getMigrationPath();
        $output = $this->laravel['view']
            ->make('laravel-entrust::migration')
            ->with(['entrust' => Config::get('entrust')])
            ->render();

        if (! file_exists($migrationPath) && $fs = fopen($migrationPath, 'x')) {
            fwrite($fs, $output);
            fclose($fs);

            return true;
        }

        return false;
    }

    /**
     * Generate the message to display when running the
     * console command showing what tables are going
     * to be created.
     */
    protected function generateMigrationMessage(): string
    {
        $tables = collect(Config::get('entrust.tables'));

        return "A migration that creates {$tables->implode(', ')} "
            .'tables will be created in database/migrations directory';
    }

    /**
     * Build a warning regarding possible duplication
     * due to already existing migrations.
     *
     * @param  array<int, string>  $existingMigrations
     */
    protected function getExistingMigrationsWarning(array $existingMigrations): string
    {
        if (count($existingMigrations) > 1) {
            $base = "Laravel Entrust migrations already exist.\nFollowing files were found: ";
        } else {
            $base = "Laravel Entrust migration already exists.\nFollowing file was found: ";
        }

        return $base.array_reduce($existingMigrations, function ($carry, $fileName) {
            return $carry."\n - ".$fileName;
        });
    }

    /**
     * Check if there is another migration
     * with the same suffix.
     *
     * @return array<int, string>
     */
    protected function alreadyExistingMigrations(): array
    {
        $matchingFiles = glob($this->getMigrationPath('*')) ?: [];

        return array_map(function ($path) {
            return basename($path);
        }, $matchingFiles);
    }

    /**
     * Get the migration path.
     *
     * The date parameter is optional for ability
     * to provide a custom value or a wildcard.
     */
    protected function getMigrationPath(?string $date = null): string
    {
        $date = $date ?: date('Y_m_d_His');

        $migrationSuffix = $this->getMigrationSuffix();

        return database_path("migrations/{$date}_{$migrationSuffix}.php");
    }

    /**
     * Get the migration suffix.
     */
    protected function getMigrationSuffix(): string
    {
        $migrationSuffix = Config::get('entrust.migrationSuffix');

        return $migrationSuffix ?: $this->migrationSuffix;
    }
}
