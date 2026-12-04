<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * Backward-compatible alias for DevelopmentSeeder.
 */
class DevSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(DevelopmentSeeder::class);
    }
}
