<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('Company.recaptcha_enabled', false);
        $this->migrator->add('Company.recaptcha_site_key', null);
        $this->migrator->add('Company.recaptcha_secret_key', null);
        $this->migrator->add('Company.recaptcha_score', 0.5);
    }
};
