<?php

declare(strict_types=1);

namespace Capell\AiSpendCaps\Filament\Pages;

use BackedEnum;
use Capell\Admin\Enums\NavigationGroupEnum;
use Capell\AiSpendCaps\Actions\BuildSpendReportAction;
use Capell\AiSpendCaps\Data\SpendReportData;
use Capell\AiSpendCaps\Settings\SpendCapSettings;
use Carbon\CarbonImmutable;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Auth\Authenticatable;
use Override;

final class AiUsagePage extends Page
{
    public const string VIEW_PERMISSION = 'View:AiUsagePage';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBar;

    protected static ?string $slug = 'ai-spend-caps/usage';

    protected static ?int $navigationSort = 61;

    protected string $view = 'capell-ai-spend-caps::filament.pages.usage';

    #[Override]
    public static function canAccess(): bool
    {
        $user = auth()->user();

        if (! $user instanceof Authenticatable) {
            return false;
        }

        if (method_exists($user, 'isGlobalAdmin') && $user->isGlobalAdmin()) {
            return true;
        }

        return $user->can(self::VIEW_PERMISSION);
    }

    #[Override]
    public static function getNavigationLabel(): string
    {
        return (string) __('capell-ai-spend-caps::package.usage_navigation_label');
    }

    #[Override]
    public static function getNavigationGroup(): NavigationGroupEnum
    {
        return NavigationGroupEnum::Settings;
    }

    #[Override]
    public function getTitle(): string
    {
        return (string) __('capell-ai-spend-caps::package.usage_title');
    }

    #[Override]
    public function getSubheading(): string
    {
        return (string) __('capell-ai-spend-caps::package.usage_subheading');
    }

    public function report(): SpendReportData
    {
        $start = CarbonImmutable::now()->startOfMonth();

        return BuildSpendReportAction::run($start, $start->addMonth());
    }

    public function budget(): float
    {
        return resolve(SpendCapSettings::class)->monthly_budget;
    }

    public function currency(): string
    {
        $currency = config('capell-ai-spend-caps.currency', 'USD');

        return is_string($currency) ? $currency : 'USD';
    }
}
