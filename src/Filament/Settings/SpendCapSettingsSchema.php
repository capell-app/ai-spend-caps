<?php

declare(strict_types=1);

namespace Capell\AiSpendCaps\Filament\Settings;

use Capell\Admin\Filament\Contracts\HasSchema;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;
use Override;

class SpendCapSettingsSchema implements HasSchema
{
    #[Override]
    public static function make(Schema $configurator): array
    {
        return [
            TextInput::make('monthly_budget')
                ->label(__('capell-ai-spend-caps::package.settings_monthly_budget'))
                ->helperText(__('capell-ai-spend-caps::package.settings_monthly_budget_info'))
                ->numeric()
                ->default(0)
                ->required()
                ->minValue(0),
            TextInput::make('per_user_daily_limit')
                ->label(__('capell-ai-spend-caps::package.settings_per_user_daily_limit'))
                ->helperText(__('capell-ai-spend-caps::package.settings_per_user_daily_limit_info'))
                ->numeric()
                ->default(0)
                ->required()
                ->minValue(0),
            Checkbox::make('hard_stop')
                ->label(__('capell-ai-spend-caps::package.settings_hard_stop'))
                ->helperText(__('capell-ai-spend-caps::package.settings_hard_stop_info')),
            TextInput::make('warning_percent')
                ->label(__('capell-ai-spend-caps::package.settings_warning_percent'))
                ->helperText(__('capell-ai-spend-caps::package.settings_warning_percent_info'))
                ->integer()
                ->default(0)
                ->required()
                ->minValue(0)
                ->maxValue(100),
            TextInput::make('warning_email')
                ->label(__('capell-ai-spend-caps::package.settings_warning_email'))
                ->helperText(__('capell-ai-spend-caps::package.settings_warning_email_info'))
                ->email()
                ->dehydrateStateUsing(static fn (?string $state): string => $state ?? ''),
        ];
    }
}
