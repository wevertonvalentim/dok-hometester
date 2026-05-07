<?php

declare(strict_types=1);

namespace App\Infrastructure\Providers;

use App\Application\Providers\ExternalDebtProvider;

final class ProviderAAdapter implements ExternalDebtProvider
{
    public function __construct(private readonly FakeProviderAClient $client)
    {
    }

    public function fetchDebts(string $plate): array
    {
        /** @var array{vehicle:string,debts:array<int,array{type:string,amount:float|string,due_date:string}>} $payload */
        $payload = json_decode($this->client->fetch($plate), true, 512, JSON_THROW_ON_ERROR);

        return [
            'placa' => $payload['vehicle'],
            'debitos' => array_map(fn (array $debt): array => [
                'tipo' => (string) $debt['type'],
                'valor' => number_format((float) $debt['amount'], 2, '.', ''),
                'vencimento' => (string) $debt['due_date'],
            ], $payload['debts']),
        ];
    }

    public function name(): string
    {
        return 'provider_a';
    }
}
