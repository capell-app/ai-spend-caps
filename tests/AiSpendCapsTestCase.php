<?php

declare(strict_types=1);

namespace Capell\AiSpendCaps\Tests;

use Capell\AIOrchestrator\Providers\AIOrchestratorServiceProvider;
use Capell\AiSpendCaps\Providers\AiSpendCapsServiceProvider;
use Capell\Core\Facades\CapellCore;
use Capell\Tests\AbstractTestCase;
use Livewire\LivewireServiceProvider;
use Override;

class AiSpendCapsTestCase extends AbstractTestCase
{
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
            LivewireServiceProvider::class,
        ];
    }

    #[Override]
    protected function getEnvironmentSetUp(mixed $app): void
    {
        parent::getEnvironmentSetUp($app);

        CapellCore::forcePackageInstalled(AIOrchestratorServiceProvider::$packageName);
        CapellCore::forcePackageInstalled(AiSpendCapsServiceProvider::$packageName);
    }
}
