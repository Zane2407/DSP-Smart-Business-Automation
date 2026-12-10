<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use RuntimeException;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->isProduction()) {
            throw new RuntimeException('The demo seeder is disabled in production. Seed roles separately and provision an administrator interactively.');
        }

        $this->call([RolePermissionSeeder::class, DemoDataSeeder::class]);
    }
}
