<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     *
     * Production seeders:
     * - SequenceSeeder: Essential invoice numbering sequences
     * - BackupSettingsSeeder: Default backup configuration
     *
     * Conditional seeders:
     * - CloudOnboardingSeeder: when cloud.enabled
     * - DemoModeSeeder: when demo.enabled
     * - DevelopmentSeeder: local non-demo sample data for full-capability testing
     */
    public function run(): void
    {
        // Always run production seeders - safe for all environments
        $this->call([
            SequenceSeeder::class,
            BackupSettingsSeeder::class,
        ]);

        if (config('cloud.enabled')) {
            $this->call([
                CloudOnboardingSeeder::class,
            ]);
        }

        if (config('demo.enabled')) {
            $this->call([
                DemoModeSeeder::class,
            ]);

            return;
        }

        if (app()->environment('local')) {
            $this->call([
                DevelopmentSeeder::class,
            ]);
        }
    }
}
