<?php

declare(strict_types=1);

namespace App\Infrastructure\Providers;

use App\Application\Providers\ExternalDebtProvider;
use SimpleXMLElement;

final class ProviderBAdapter implements ExternalDebtProvider
{
    public function __construct(private readonly FakeProviderBClient $client)
    {
    }

    public function fetchDebts(string $plate): array
    {
        $xml = new SimpleXMLElement($this->client->fetch($plate));

        $debts = [];
        if (isset($xml->debts->debt)) {
            foreach ($xml->debts->debt as $debt) {
                $debts[] = [
                    'tipo' => (string) $debt->category,
                    'valor' => number_format((float) $debt->value, 2, '.', ''),
                    'vencimento' => (string) $debt->expiration,
                ];
            }
        }

        return [
            'placa' => (string) $xml->plate,
            'debitos' => $debts,
        ];
    }

    public function name(): string
    {
        return 'provider_b';
    }
}
