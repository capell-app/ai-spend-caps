<?php

declare(strict_types=1);

namespace Capell\AiSpendCaps\Providers;

use Capell\Admin\Data\Extensions\ExtensionManagementSurfaceData;
use Capell\Admin\Facades\CapellAdmin;
use Capell\AIOrchestrator\Support\AIOrchestratorPolicyGuardrailRegistry;
use Capell\AiSpendCaps\Filament\Settings\SpendCapSettingsSchema;
use Capell\AiSpendCaps\Guardrails\SpendCapPolicyGuardrail;
use Capell\AiSpendCaps\Guardrails\SpendCapProviderCallGuard;
use Capell\AiSpendCaps\Settings\SpendCapSettings;
use Capell\Core\Enums\PackageTypeEnum;
use Capell\Core\Support\Packages\AbstractPackageServiceProvider;
use Override;
use Spatie\LaravelPackageTools\Package;

final class AiSpendCapsServiceProvider extends AbstractPackageServiceProvider
{
    public static string $name = 'capell-ai-spend-caps';

    public static string $packageName = 'capell-app/ai-spend-caps';

    public static PackageTypeEnum $type = PackageTypeEnum::Plugin;

    #[Override]
    public function configurePackage(Package $package): void
    {
        $package
            ->name('capell-ai-spend-caps')
            ->hasConfigFile('capell-ai-spend-caps')
            ->hasTranslations()
            ->hasMigrations(['2026_11_11_000002_index_ai_generation_histories_for_spend'])
            ->hasViews('capell-ai-spend-caps');
    }

    #[Override]
    protected function bootInstalledRuntime(): void
    {
        $this->surface()->settingsSchema('ai-spend-caps', SpendCapSettingsSchema::class);
        $this->surface()->settingsClass('ai-spend-caps', SpendCapSettings::class);
        CapellAdmin::registerExtensionManagementSurface(ExtensionManagementSurfaceData::settings(
            packageName: self::$packageName,
            label: 'capell-ai-spend-caps::package.settings_surface',
            settingsGroup: 'ai-spend-caps',
            icon: 'heroicon-o-banknotes',
        ));

        $this->callAfterResolving(
            AIOrchestratorPolicyGuardrailRegistry::class,
            static function (AIOrchestratorPolicyGuardrailRegistry $registry): void {
                $registry->register('spend-caps', resolve(SpendCapPolicyGuardrail::class));
                $registry->registerProviderCallGuard('spend-caps', resolve(SpendCapProviderCallGuard::class));
            },
        );
    }
}
