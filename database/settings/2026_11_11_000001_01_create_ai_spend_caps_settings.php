<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        foreach ([
            'monthly_budget' => 0.0,
            'per_user_daily_limit' => 0.0,
            'hard_stop' => true,
            'warning_percent' => 80,
            'warning_email' => '',
        ] as $property => $default) {
            if (! $this->migrator->exists('ai-spend-caps.' . $property)) {
                $this->migrator->add('ai-spend-caps.' . $property, $default);
            }
        }
    }
};
