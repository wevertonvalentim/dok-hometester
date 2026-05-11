<?php

declare(strict_types=1);

namespace App\Infrastructure\Providers;

use App\Application\Providers\ExternalDebtProvider;

final class ProviderCAdapter implements ExternalDebtProvider
{
    public function __construct(private readonly FakeProviderCClient $client)
    {
    }

    public function fetchDebts(string $plate): array
    {
        $payload = $this->client->fetch($plate);

        $stream = fopen('php://temp', 'r+');
        fwrite($stream, $payload);
        rewind($stream);

        // Skip CSV header: vehicle;type;amount;duedate
        fgetcsv($stream, 0, ';');

        $debts = [];
        $resolvedPlate = $plate;

        while (($row = fgetcsv($stream, 0, ';')) !== false) {
            if (count($row) < 4) {
                continue;
            }

            $resolvedPlate = (string) $row[0] !== '' ? (string) $row[0] : $resolvedPlate;

            $debts[] = [
                'tipo' => (string) $row[1],
                'valor' => number_format((float) $row[2], 2, '.', ''),
                'vencimento' => (string) $row[3],
            ];
        }

        fclose($stream);

        return [
            'placa' => $resolvedPlate,
            'debitos' => $debts,
        ];
    }

    public function name(): string
    {
        return 'provider_c';
    }
}
