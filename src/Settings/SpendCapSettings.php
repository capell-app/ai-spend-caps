<?php

declare(strict_types=1);

namespace Capell\AiSpendCaps\Settings;

use Capell\AiSpendCaps\Filament\Settings\SpendCapSettingsSchema;
use Capell\Core\Contracts\SettingsContract;
use Override;
use Spatie\LaravelSettings\Settings;

class SpendCapSettings extends Settings implements SettingsContract
{
    /** Most that may be spent in a calendar month, in the configured currency. 0 means no limit. */
    public float $monthly_budget;

    /** Most one person may spend in a day. 0 means no limit. */
    public float $per_user_daily_limit;

    /** When on, AI runs are refused once a limit is reached. When off, limits only warn. */
    public bool $hard_stop;

    /** Percentage of the monthly budget at which the warning email is sent. */
    public int $warning_percent;

    public string $warning_email;

    #[Override]
    public static function group(): string
    {
        return 'ai-spend-caps';
    }

    public static function schema(): string
    {
        return SpendCapSettingsSchema::class;
    }
}
