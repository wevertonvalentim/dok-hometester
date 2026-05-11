<?php

declare(strict_types=1);

namespace App\Providers;

use App\Application\DebtSimulationService;
use App\Application\InterestCalculator;
use App\Application\PaymentSimulator;
use App\Application\Providers\ExternalDebtProvider;
use App\Infrastructure\Providers\FakeProviderAClient;
use App\Infrastructure\Providers\FakeProviderBClient;
use App\Infrastructure\Providers\FakeProviderCClient;
use App\Infrastructure\Providers\ProviderAAdapter;
use App\Infrastructure\Providers\ProviderBAdapter;
use App\Infrastructure\Providers\ProviderCAdapter;
use Carbon\CarbonImmutable;
use Illuminate\Support\ServiceProvider;

final class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(InterestCalculator::class, function () {
            $referenceDate = CarbonImmutable::parse((string) config('debt.reference_date'), 'UTC')->startOfDay();

            return new InterestCalculator($referenceDate);
        });

        $this->app->singleton(PaymentSimulator::class, fn () => new PaymentSimulator());

        $this->app->singleton(FakeProviderAClient::class, fn () => new FakeProviderAClient());
        $this->app->singleton(FakeProviderBClient::class, fn () => new FakeProviderBClient());
        $this->app->singleton(FakeProviderCClient::class, fn () => new FakeProviderCClient());

        $this->app->bind(ProviderAAdapter::class, fn () => new ProviderAAdapter($this->app->make(FakeProviderAClient::class)));
        $this->app->bind(ProviderBAdapter::class, fn () => new ProviderBAdapter($this->app->make(FakeProviderBClient::class)));
        $this->app->bind(ProviderCAdapter::class, fn () => new ProviderCAdapter($this->app->make(FakeProviderCClient::class)));

        $this->app->singleton(DebtSimulationService::class, function () {
            $providers = $this->resolveProvidersInOrder((array) config('debt.provider_order', []));

            return new DebtSimulationService(
                providers: $providers,
                interestCalculator: $this->app->make(InterestCalculator::class),
                paymentSimulator: $this->app->make(PaymentSimulator::class),
            );
        });
    }

    public function boot(): void
    {
    }

    /** @return array<int,ExternalDebtProvider> */
    private function resolveProvidersInOrder(array $order): array
    {
        $map = [
            'provider_a' => ProviderAAdapter::class,
            'provider_b' => ProviderBAdapter::class,
            'provider_c' => ProviderCAdapter::class,
        ];

        $providers = [];

        foreach ($order as $providerName) {
            if (! isset($map[$providerName])) {
                continue;
            }

            $providers[] = $this->app->make($map[$providerName]);
        }

        return $providers;
    }
}
