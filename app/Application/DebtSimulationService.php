<?php

declare(strict_types=1);

namespace App\Application;

use App\Application\Providers\ExternalDebtProvider;
use App\Domain\Debt\DebtType;
use App\Domain\Provider\AllProvidersUnavailableException;
use App\Domain\Provider\ProviderUnavailableException;
use App\Support\Decimal;
use App\Support\PlateMasker;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

final class DebtSimulationService
{
    /** @param array<int,ExternalDebtProvider> $providers */
    public function __construct(
        private readonly array $providers,
        private readonly InterestCalculator $interestCalculator,
        private readonly PaymentSimulator $paymentSimulator,
    ) {
    }

    public function simulate(string $plate): array
    {
        $canonical = $this->fetchWithFallback($plate);
        $ipvaInterestBase = $this->resolveIpvaInterestBase($canonical['debitos']);

        $debts = [];
        $updatedValues = [];
        $originalValues = [];
        $byType = [];

        foreach ($canonical['debitos'] as $debt) {
            $interestBase = $debt['tipo'] === DebtType::MULTA ? $ipvaInterestBase : null;
            $result = $this->interestCalculator->calculate(
                $debt['tipo'],
                $debt['valor'],
                $debt['vencimento'],
                $interestBase
            );

            $item = [
                'tipo' => $debt['tipo'],
                'valor_original' => Decimal::money(Decimal::of($debt['valor'])),
                'valor_atualizado' => $result['valor_atualizado'],
                'vencimento' => $debt['vencimento'],
                'dias_atraso' => $result['dias_atraso'],
            ];

            $debts[] = $item;
            $originalValues[] = $item['valor_original'];
            $updatedValues[] = $item['valor_atualizado'];
            $byType[$item['tipo']][] = $item['valor_atualizado'];
        }

        $totalOriginal = Decimal::sumMoney($originalValues);
        $totalUpdated = Decimal::sumMoney($updatedValues);

        return [
            'placa' => $canonical['placa'],
            'debitos' => $debts,
            'resumo' => [
                'total_original' => $totalOriginal,
                'total_atualizado' => $totalUpdated,
            ],
            'pagamentos' => [
                'opcoes' => $this->buildPaymentOptions($totalUpdated, $byType),
            ],
        ];
    }

    /** @param array<int,array{tipo:string,valor:string,vencimento:string}> $debts */
    private function resolveIpvaInterestBase(array $debts): ?string
    {
        $ipvaValues = [];

        foreach ($debts as $debt) {
            if ($debt['tipo'] !== DebtType::IPVA) {
                continue;
            }

            $ipvaValues[] = $debt['valor'];
        }

        if ($ipvaValues === []) {
            return null;
        }

        return Decimal::sumMoney($ipvaValues);
    }

    private function fetchWithFallback(string $plate): array
    {
        $errors = [];
        $successfulResults = [];

        foreach ($this->providers as $provider) {
            if ($this->isCircuitOpen($provider->name())) {
                $errors[] = $provider->name().'_circuit_open';

                Log::warning('provider_circuit_open', [
                    'provider' => $provider->name(),
                    'plate' => PlateMasker::mask($plate),
                ]);

                continue;
            }

            try {
                $result = $this->fetchWithRetry($provider, $plate);
                $this->registerProviderSuccess($provider->name());
                $successfulResults[] = [
                    'provider' => $provider->name(),
                    'result' => $result,
                ];
            } catch (ProviderUnavailableException $exception) {
                $errors[] = $exception->provider;
                $this->registerProviderFailure($provider->name());

                Log::warning('provider_failure', [
                    'provider' => $provider->name(),
                    'plate' => PlateMasker::mask($plate),
                    'reason' => $exception->getMessage(),
                ]);
            }
        }

        if ($successfulResults !== []) {
            return $this->resolveDivergence($successfulResults, $plate);
        }

        Log::error('all_providers_unavailable', [
            'providers' => $errors,
            'plate' => PlateMasker::mask($plate),
        ]);

        throw new AllProvidersUnavailableException();
    }

    /**
     * @param array<int,array{provider:string,result:array{placa:string,debitos:array<int,array{tipo:string,valor:string,vencimento:string}>}}> $successfulResults
     */
    private function resolveDivergence(array $successfulResults, string $plate): array
    {
        $strategy = (string) config('debt.divergence.strategy', 'lowest_total');

        if ($strategy !== 'lowest_total') {
            return $successfulResults[0]['result'];
        }

        $selected = $successfulResults[0];
        $selectedTotal = $this->sumOriginalDebtValues($selected['result']['debitos']);

        foreach ($successfulResults as $candidate) {
            $candidateTotal = $this->sumOriginalDebtValues($candidate['result']['debitos']);

            if ($candidateTotal < $selectedTotal) {
                $selected = $candidate;
                $selectedTotal = $candidateTotal;
            }
        }

        Log::info('provider_divergence_resolved', [
            'strategy' => 'lowest_total',
            'selected_provider' => $selected['provider'],
            'selected_total' => number_format($selectedTotal, 2, '.', ''),
            'plate' => PlateMasker::mask($plate),
        ]);

        return $selected['result'];
    }

    /** @param array<int,array{tipo:string,valor:string,vencimento:string}> $debts */
    private function sumOriginalDebtValues(array $debts): float
    {
        $total = 0.0;

        foreach ($debts as $debt) {
            $total += (float) $debt['valor'];
        }

        return $total;
    }

    private function fetchWithRetry(ExternalDebtProvider $provider, string $plate): array
    {
        $maxAttempts = max(1, (int) config('debt.resilience.retry.max_attempts', 1));
        $baseDelayMs = max(0, (int) config('debt.resilience.retry.base_delay_ms', 0));
        $maxDelayMs = max(0, (int) config('debt.resilience.retry.max_delay_ms', 0));
        $multiplier = max(1.0, (float) config('debt.resilience.retry.backoff_multiplier', 2));

        $attempt = 0;

        while (true) {
            $attempt++;

            try {
                return $provider->fetchDebts($plate);
            } catch (ProviderUnavailableException $exception) {
                if ($attempt >= $maxAttempts) {
                    throw $exception;
                }

                Log::warning('provider_retry', [
                    'provider' => $provider->name(),
                    'plate' => PlateMasker::mask($plate),
                    'attempt' => $attempt,
                    'max_attempts' => $maxAttempts,
                ]);

                $this->sleepWithBackoff($attempt, $baseDelayMs, $maxDelayMs, $multiplier);
            }
        }
    }

    private function sleepWithBackoff(int $attempt, int $baseDelayMs, int $maxDelayMs, float $multiplier): void
    {
        if ($baseDelayMs <= 0) {
            return;
        }

        $delay = (int) round($baseDelayMs * ($multiplier ** ($attempt - 1)));

        if ($maxDelayMs > 0) {
            $delay = min($delay, $maxDelayMs);
        }

        if ($delay > 0) {
            usleep($delay * 1000);
        }
    }

    private function isCircuitOpen(string $providerName): bool
    {
        if (! (bool) config('debt.resilience.circuit_breaker.enabled', true)) {
            return false;
        }

        return (int) Cache::get($this->circuitOpenUntilKey($providerName), 0) > time();
    }

    private function registerProviderFailure(string $providerName): void
    {
        if (! (bool) config('debt.resilience.circuit_breaker.enabled', true)) {
            return;
        }

        $threshold = max(1, (int) config('debt.resilience.circuit_breaker.failure_threshold', 3));
        $cooldownSeconds = max(1, (int) config('debt.resilience.circuit_breaker.cooldown_seconds', 30));

        Cache::add($this->failureCountKey($providerName), 0, $cooldownSeconds * 2);
        $failures = Cache::increment($this->failureCountKey($providerName));

        if ($failures < $threshold) {
            return;
        }

        $openUntil = time() + $cooldownSeconds;

        Cache::put($this->circuitOpenUntilKey($providerName), $openUntil, $cooldownSeconds);
        Cache::forget($this->failureCountKey($providerName));

        Log::warning('provider_circuit_opened', [
            'provider' => $providerName,
            'cooldown_seconds' => $cooldownSeconds,
        ]);
    }

    private function registerProviderSuccess(string $providerName): void
    {
        Cache::forget($this->failureCountKey($providerName));
        Cache::forget($this->circuitOpenUntilKey($providerName));
    }

    private function failureCountKey(string $providerName): string
    {
        return 'provider:'.$providerName.':failures';
    }

    private function circuitOpenUntilKey(string $providerName): string
    {
        return 'provider:'.$providerName.':circuit_open_until';
    }

    /** @param array<string,array<int,string>> $byType */
    private function buildPaymentOptions(string $totalUpdated, array $byType): array
    {
        $options = [[
            'tipo' => 'TOTAL',
            'valor_base' => $totalUpdated,
        ]];

        foreach ($byType as $type => $values) {
            $options[] = [
                'tipo' => 'SOMENTE_'.$type,
                'valor_base' => Decimal::sumMoney($values),
            ];
        }

        return array_map(function (array $option): array {
            return [
                'tipo' => $option['tipo'],
                'valor_base' => $option['valor_base'],
                ...$this->paymentSimulator->simulate($option['valor_base']),
            ];
        }, $options);
    }
}
