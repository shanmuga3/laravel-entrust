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

class SetupCommand extends Command
{
    /**
     * The console command name.
     *
     * @var string
     */
    protected $name = 'laravel-entrust:setup';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Setup migration and Seed for Laravel Entrust';

    /**
     * Commands to call with their description.
     *
     * @var array<string, string>
     */
    protected array $calls = [
        'laravel-entrust:migration' => 'Creating migration...',
        'laravel-entrust:seeder' => 'Creating Seeds...',
        'laravel-entrust:role' => 'Creating Roles Model...',
        'laravel-entrust:permission' => 'Creating Permission Model...',
    ];

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        foreach ($this->calls as $command => $info) {
            $this->line(PHP_EOL.$info);

            if ($this->call($command) !== self::SUCCESS) {
                return self::FAILURE;
            }
        }

        return self::SUCCESS;
    }
}
