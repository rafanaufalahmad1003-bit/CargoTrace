<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

class SeedDemoIfEmpty extends Command
{
    protected $signature = 'cargotrace:seed-demo-if-empty';

    protected $description = 'Seed the demo dataset once, only when the database has no users';

    public function handle(): int
    {
        if (User::query()->exists()) {
            $this->info('Demo data already present, skipping seed.');

            return self::SUCCESS;
        }

        $this->call('db:seed', ['--force' => true]);

        return self::SUCCESS;
    }
}
