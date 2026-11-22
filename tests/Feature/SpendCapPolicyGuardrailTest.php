<?php

declare(strict_types=1);

use Capell\AIOrchestrator\Actions\RunAIOrchestratorCapabilityAction;
use Capell\AIOrchestrator\Data\AIOrchestratorCapabilityData;
use Capell\AIOrchestrator\Data\AIOrchestratorRunData;
use Capell\AIOrchestrator\Enums\AIOrchestratorApprovalLevel;
use Capell\AIOrchestrator\Exceptions\AIOrchestratorPolicyGuardrailException;
use Capell\AIOrchestrator\Models\AIGenerationHistory;
use Capell\AIOrchestrator\Support\AIOrchestratorPolicyGuardrailRegistry;
use Capell\AiSpendCaps\Actions\BuildSpendReportAction;
use Capell\AiSpendCaps\Events\AiSpendWarningReached;
use Capell\AiSpendCaps\Filament\Pages\AiUsagePage;
use Capell\AiSpendCaps\Guardrails\SpendCapPolicyGuardrail;
use Capell\AiSpendCaps\Guardrails\SpendCapProviderCallGuard;
use Capell\AiSpendCaps\Notifications\AiSpendWarningNotification;
use Capell\AiSpendCaps\Settings\SpendCapSettings;
use Capell\AiSpendCaps\Support\ModelPrices;
use Capell\AiSpendCaps\Support\SpendCapChecker;
use Capell\Core\Models\Site;
use Capell\Tests\Fixtures\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Auth\GenericUser;
use Illuminate\Auth\GenericUser as ProviderUser;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;

/** @param array<string, mixed> $overrides */
function spendCapSettings(array $overrides = []): SpendCapSettings
{
    $settings = Mockery::mock(SpendCapSettings::class)->makePartial();
    $values = ['monthly_budget' => 10.0, 'per_user_daily_limit' => 2.0, 'hard_stop' => true, 'warning_percent' => 80, 'warning_email' => 'owner@example.test', ...$overrides];

    foreach ($values as $property => $value) {
        $settings->{$property} = $value;
    }

    return $settings;
}

/** @param  array<string, mixed>  $overrides */
function spendCapGuardrail(array $overrides = []): SpendCapPolicyGuardrail
{
    app()->instance(SpendCapSettings::class, spendCapSettings($overrides));

    return new SpendCapPolicyGuardrail(new SpendCapChecker);
}

/** Records one run costing exactly $cost at the default 5/15 per million tokens: all prompt tokens. */
function recordSpend(float $cost, ?int $userId = 1, string $action = 'SuggestPageTitlesAction', ?int $siteId = null, ?CarbonImmutable $at = null): void
{
    $history = new AIGenerationHistory;
    $history->forceFill([
        'action' => $action,
        'model' => 'unpriced-model',
        'prompt_tokens' => (int) round($cost / 5 * 1_000_000),
        'completion_tokens' => 0,
        'total_tokens' => (int) round($cost / 5 * 1_000_000),
        'duration' => 0.1,
        'failed' => false,
        'created_by_user_id' => $userId,
        'site_id' => $siteId,
    ])->save();

    if ($at instanceof CarbonImmutable) {
        AIGenerationHistory::query()->whereKey($history->getKey())->toBase()->update(['created_at' => $at]);
    }
}

/** @return array{AIOrchestratorRunData, AIOrchestratorCapabilityData} */
function spendCapRun(?int $userId = 1): array
{
    return [
        new AIOrchestratorRunData('ai-authoring', 'suggest-title', '', [], $userId === null ? null : new GenericUser(['id' => $userId])),
        new AIOrchestratorCapabilityData('suggest-title', 'Suggest title', 'x', stdClass::class, AIOrchestratorApprovalLevel::Draft),
    ];
}

beforeEach(function (): void {
    Cache::flush();
    Notification::fake();
});

it('estimates spend from tokens with the longest matching model price', function (): void {
    $prices = new ModelPrices([
        'default' => ['input' => 5.0, 'output' => 15.0],
        'gpt-4o' => ['input' => 2.5, 'output' => 10.0],
        'gpt-4o-mini' => ['input' => 0.15, 'output' => 0.6],
    ]);

    expect($prices->estimate('gpt-4o-mini-2024', 1_000_000, 1_000_000))->toEqualWithDelta(0.75, 0.0001)
        ->and($prices->estimate('gpt-4o', 1_000_000, 0))->toEqualWithDelta(2.5, 0.0001)
        ->and($prices->estimate('something-else', 0, 1_000_000))->toEqualWithDelta(15.0, 0.0001);
});

it('denies a run past the monthly budget with a translated message', function (): void {
    recordSpend(10.5, userId: 7);
    [$run, $capability] = spendCapRun(userId: 1);
    $guardrail = spendCapGuardrail(['per_user_daily_limit' => 0.0]);

    expect($guardrail->allows($run, $capability))->toBeFalse()
        ->and($guardrail->denialMessage($run, $capability))->toBe(__('capell-ai-spend-caps::package.denied_monthly_budget'))
        ->and($guardrail->denialMessage($run, $capability))->not->toBe('capell-ai-spend-caps::package.denied_monthly_budget');
});

it('denies a person past their daily limit but not someone else', function (): void {
    recordSpend(2.5, userId: 1);
    $guardrail = spendCapGuardrail();

    [$first, $capability] = spendCapRun(userId: 1);
    [$second] = spendCapRun(userId: 2);

    expect($guardrail->allows($first, $capability))->toBeFalse()
        ->and($guardrail->denialMessage($first, $capability))->toBe(__('capell-ai-spend-caps::package.denied_daily_limit'))
        ->and($guardrail->allows($second, $capability))->toBeTrue();
});

it('does not count yesterday against the daily limit', function (): void {
    recordSpend(2.5, userId: 1, at: CarbonImmutable::now()->startOfDay()->subHour());
    [$run, $capability] = spendCapRun(userId: 1);

    expect((spendCapGuardrail(['monthly_budget' => 0.0]))->allows($run, $capability))->toBeTrue();
});

it('only warns when the hard stop is off', function (): void {
    recordSpend(50.0);
    [$run, $capability] = spendCapRun();

    expect((spendCapGuardrail(['hard_stop' => false]))->allows($run, $capability))->toBeTrue();
});

it('allows everything when no limits are set', function (): void {
    recordSpend(500.0);
    [$run, $capability] = spendCapRun();

    expect((spendCapGuardrail(['monthly_budget' => 0.0, 'per_user_daily_limit' => 0.0]))->allows($run, $capability))->toBeTrue();
});

it('sends the warning email once past the threshold and not again', function (): void {
    Event::fake([AiSpendWarningReached::class]);
    recordSpend(8.5, userId: 9);
    [$run, $capability] = spendCapRun(userId: 1);
    $guardrail = spendCapGuardrail(['per_user_daily_limit' => 0.0]);

    expect($guardrail->allows($run, $capability))->toBeTrue()
        ->and($guardrail->allows($run, $capability))->toBeTrue();

    Notification::assertSentOnDemandTimes(AiSpendWarningNotification::class, 1);
    Event::assertDispatchedTimes(AiSpendWarningReached::class, 1);
});

it('sends no warning below the threshold', function (): void {
    recordSpend(5.0, userId: 9);
    [$run, $capability] = spendCapRun(userId: 1);

    (spendCapGuardrail(['per_user_daily_limit' => 0.0]))->allows($run, $capability);

    Notification::assertNothingSent();
});

it('lists this month spend by capability, user and site', function (): void {
    recordSpend(3.0, userId: 1, action: 'SuggestPageTitlesAction', siteId: 5);
    recordSpend(1.0, userId: 2, action: 'GeneratorPageContentAction', siteId: 5);
    recordSpend(2.0, userId: null, action: 'GeneratorPageContentAction');
    recordSpend(99.0, userId: 1, at: CarbonImmutable::now()->startOfMonth()->subDay());

    $start = CarbonImmutable::now()->startOfMonth();
    $report = BuildSpendReportAction::run($start, $start->addMonth());

    expect($report->total)->toEqualWithDelta(6.0, 0.001)
        ->and($report->byCapability['SuggestPageTitlesAction'])->toEqualWithDelta(3.0, 0.001)
        ->and($report->byCapability['GeneratorPageContentAction'])->toEqualWithDelta(3.0, 0.001)
        ->and($report->byUser)->toHaveKeys(['1', '2', 'system'])
        ->and(collect($report->bySite)->get('5'))->toEqualWithDelta(4.0, 0.001)
        ->and(collect($report->bySite)->get('none'))->toEqualWithDelta(2.0, 0.001);
});

it('is registered with the orchestrator and stops a real capability run past the budget', function (): void {
    app()->instance(SpendCapSettings::class, spendCapSettings(['per_user_daily_limit' => 0.0]));
    recordSpend(12.0, userId: 9);

    expect(resolve(AIOrchestratorPolicyGuardrailRegistry::class)->guardrails())->toHaveKey('spend-caps');

    [$run] = spendCapRun(userId: null);
    $run->internal = true;

    expect(fn () => RunAIOrchestratorCapabilityAction::run($run))
        ->toThrow(AIOrchestratorPolicyGuardrailException::class, __('capell-ai-spend-caps::package.denied_monthly_budget'));
});

it('refuses a direct provider call past the budget and is registered with the orchestrator', function (): void {
    app()->instance(SpendCapSettings::class, spendCapSettings(['per_user_daily_limit' => 0.0]));
    recordSpend(11.0);

    $guards = resolve(AIOrchestratorPolicyGuardrailRegistry::class)->providerCallGuards();

    expect($guards)->toHaveKey('spend-caps')
        ->and((new SpendCapProviderCallGuard(new SpendCapChecker))->denialFor('gpt-4o', 1))
        ->toBe(__('capell-ai-spend-caps::package.denied_monthly_budget'));
});

it('prices rows that only record a total at the output rate', function (): void {
    $prices = new ModelPrices(['default' => ['input' => 5, 'output' => 15]]);

    expect($prices->estimate('x', 0, 0, 1_000_000))->toEqualWithDelta(15.0, 0.001)
        ->and($prices->estimate('x', 400_000, 100_000, 1_000_000))->toEqualWithDelta(2.0 + 1.5 + 7.5, 0.001);
});

it('never lets a failing warning email stop the run and tries again next time', function (): void {
    Notification::shouldReceive('route')->andThrow(new RuntimeException('smtp down'));
    recordSpend(9.0);
    [$run, $capability] = spendCapRun(null);

    expect(spendCapGuardrail(['per_user_daily_limit' => 0.0])->allows($run, $capability))->toBeTrue()
        ->and(Cache::has('capell-ai-spend-caps:warning:' . now()->format('Y-m')))->toBeFalse();
});

it('keeps the warning for later when no email address is set', function (): void {
    recordSpend(9.0);
    [$run, $capability] = spendCapRun(null);

    spendCapGuardrail(['per_user_daily_limit' => 0.0, 'warning_email' => ''])->allows($run, $capability);

    expect(Cache::has('capell-ai-spend-caps:warning:' . now()->format('Y-m')))->toBeFalse();
});

it('shows the usage page only to people allowed to view it', function (): void {
    $plain = new class(['id' => 9]) extends ProviderUser
    {
        public function can(string $ability): bool
        {
            return false;
        }
    };
    $allowed = new class(['id' => 10]) extends ProviderUser
    {
        public function can(string $ability): bool
        {
            return $ability === 'View:AiUsagePage';
        }
    };

    $this->actingAs($plain);
    expect(AiUsagePage::canAccess())->toBeFalse();

    $this->actingAs($allowed);
    expect(AiUsagePage::canAccess())->toBeTrue();
});

it('shows names, not raw ids, on the usage page tables', function (): void {
    $user = User::factory()->create(['name' => 'Alex Editor']);
    $site = Site::factory()->create(['name' => 'Harbour Café']);
    recordSpend(1.0, userId: (int) $user->getKey(), siteId: (int) $site->getKey());
    recordSpend(1.0, userId: null, siteId: null);
    recordSpend(1.0, userId: 99999, siteId: null);

    $tables = (new AiUsagePage)->tables();
    $users = array_column($tables['usage_by_user'], 'label');
    $sites = array_column($tables['usage_by_site'], 'label');

    expect($users)->toContain('Alex Editor', __('capell-ai-spend-caps::package.usage_label_system'), __('capell-ai-spend-caps::package.usage_label_deleted_user', ['id' => 99999]))
        ->and($sites)->toContain('Harbour Café', __('capell-ai-spend-caps::package.usage_label_no_site'))
        ->and($users)->not->toContain((string) $user->getKey())
        ->and($sites)->not->toContain((string) $site->getKey(), 'none');
});
