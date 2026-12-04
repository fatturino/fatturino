<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        // Mid-year deploys should not force the gate; it starts on the next 1 January.
        $this->migrator->add('company.fiscal_year_confirmed', (int) now()->year);
    }
};
