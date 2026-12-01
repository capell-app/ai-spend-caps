<?php

declare(strict_types=1);

namespace Capell\AiSpendCaps\Tests;

use Capell\Admin\Facades\CapellAdmin;
use Capell\Admin\Providers\AdminServiceProvider;
use Capell\Admin\Providers\Filament\AdminPanelProvider;
use Capell\AIOrchestrator\Providers\AIOrchestratorServiceProvider;
use Capell\AiSpendCaps\Providers\AiSpendCapsServiceProvider;
use Capell\Core\Facades\CapellCore;
use Capell\Tests\AbstractTestCase;
use Livewire\LivewireServiceProvider;
use Override;

class AiSpendCapsTestCase extends AbstractTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->registerAndMigrateSettings(
            CapellCore::getSettingMigrations(),
            __DIR__ . '/../../../vendor/capell-app/core/database/settings',
        );

        $this->registerAndMigrateSettings(
            CapellAdmin::getSettingMigrations(),
            __DIR__ . '/../../../vendor/capell-app/admin/database/settings',
        );

        $this->registerAndMigrateSettings(
            ['2026_11_11_000001_01_create_ai_spend_caps_settings'],
            __DIR__ . '/../database/settings',
        );
    }

    protected function getPackageServiceName(): string
    {
        return 'capell-ai-spend-caps';
    }

    /** @return class-string[] */
    #[Override]
    protected function getPackageProviders(mixed $app): array
    {
        return [
            ...parent::getPackageProviders($app),
            AIOrchestratorServiceProvider::class,
            AiSpendCapsServiceProvider::class,
            AdminPanelProvider::class,
            AdminServiceProvider::class,
            LivewireServiceProvider::class,
        ];
    }

    #[Override]
    protected function getEnvironmentSetUp(mixed $app): void
    {
        parent::getEnvironmentSetUp($app);

        CapellCore::forcePackageInstalled(AdminServiceProvider::$packageName);
        CapellCore::forcePackageInstalled(AIOrchestratorServiceProvider::$packageName);
        CapellCore::forcePackageInstalled(AiSpendCapsServiceProvider::$packageName);
    }
}
