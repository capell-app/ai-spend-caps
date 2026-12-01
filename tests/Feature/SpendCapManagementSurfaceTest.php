<?php

declare(strict_types=1);

use Capell\Admin\Actions\Extensions\ResolveExtensionAssetPathAction;
use Capell\Admin\Filament\Pages\ExtensionsPage;
use Capell\AiSpendCaps\Settings\SpendCapSettings;
use Capell\Tests\Support\Concerns\CreatesAdminUser;
use Livewire\Livewire;

uses(CreatesAdminUser::class);

it('opens the spend cap settings from the Extensions screen and saves them', function (): void {
    // Marketplace thumbnail decoding is unrelated to the management form.
    app()->instance(ResolveExtensionAssetPathAction::class, Mockery::mock(new ResolveExtensionAssetPathAction)->shouldReceive('handle')->andReturn(null)->getMock());
    $this->actingAsAdmin();

    Livewire::withQueryParams([
        'manage' => 'capell-app/ai-spend-caps',
        'surface' => 'ai-spend-caps',
    ])
        ->test(ExtensionsPage::class)
        ->assertSuccessful()
        ->assertMountedActionModalSee(__('capell-ai-spend-caps::package.settings_surface'))
        ->assertMountedActionModalSee(__('capell-ai-spend-caps::package.settings_monthly_budget'))
        ->fillForm([
            'monthly_budget' => 250,
            'per_user_daily_limit' => 5,
            'hard_stop' => true,
            'warning_percent' => 80,
            'warning_email' => 'owner@example.test',
        ])
        ->callMountedAction()
        ->assertHasNoActionErrors()
        ->assertNotified(__('capell-admin::message.settings_saved'));

    $settings = resolve(SpendCapSettings::class);
    $settings->refresh();

    expect($settings->monthly_budget)->toEqual(250.0)
        ->and($settings->per_user_daily_limit)->toEqual(5.0)
        ->and($settings->hard_stop)->toBeTrue()
        ->and($settings->warning_percent)->toBe(80)
        ->and($settings->warning_email)->toBe('owner@example.test');
});

it('refuses a warning level that is not a whole percentage', function (): void {
    app()->instance(ResolveExtensionAssetPathAction::class, Mockery::mock(new ResolveExtensionAssetPathAction)->shouldReceive('handle')->andReturn(null)->getMock());
    $this->actingAsAdmin();

    Livewire::withQueryParams([
        'manage' => 'capell-app/ai-spend-caps',
        'surface' => 'ai-spend-caps',
    ])
        ->test(ExtensionsPage::class)
        ->fillForm([
            'monthly_budget' => 250,
            'per_user_daily_limit' => 5,
            'warning_percent' => 80.5,
        ])
        ->callMountedAction()
        ->assertHasActionErrors(['warning_percent']);
});
