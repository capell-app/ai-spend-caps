<?php

declare(strict_types=1);

namespace Capell\AiSpendCaps\Filament\Pages;

use BackedEnum;
use Capell\Admin\Enums\NavigationGroupEnum;
use Capell\AiSpendCaps\Actions\BuildSpendReportAction;
use Capell\AiSpendCaps\Actions\ResolveSpendReportLabelsAction;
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

    /**
     * The usage tables, each as a list of label and amount so two people with the same name stay separate rows.
     *
     * @return array<string, list<array{label: string, amount: float}>>
     */
    public function tables(): array
    {
        $report = $this->report();
        $users = ResolveSpendReportLabelsAction::run($report->byUser, ResolveSpendReportLabelsAction::USERS);
        $sites = ResolveSpendReportLabelsAction::run($report->bySite, ResolveSpendReportLabelsAction::SITES);
        $rows = static fn (array $spend, array $labels): array => array_map(
            static fn (string|int $key, float $amount): array => ['label' => $labels[(string) $key] ?? (string) $key, 'amount' => $amount],
            array_keys($spend),
            array_values($spend),
        );

        return [
            'usage_by_capability' => $rows($report->byCapability, []),
            'usage_by_user' => $rows($report->byUser, $users),
            'usage_by_site' => $rows($report->bySite, $sites),
        ];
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
