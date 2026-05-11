<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Infrastructure\Providers\FakeProviderCClient;
use App\Infrastructure\Providers\ProviderCAdapter;
use Tests\TestCase;

final class ProviderCAdapterTest extends TestCase
{
    public function test_parses_semicolon_csv_payload_into_canonical_structure(): void
    {
        config([
            'debt.provider_c.fail' => false,
            'debt.provider_c.data.ABC1234' => [
                [
                    'type' => 'IPVA',
                    'amount' => 1500,
                    'due_date' => '2024-01-10',
                ],
                [
                    'type' => 'MULTA',
                    'amount' => 300.50,
                    'due_date' => '2024-02-15',
                ],
            ],
        ]);

        $adapter = new ProviderCAdapter(new FakeProviderCClient());

        $result = $adapter->fetchDebts('ABC1234');

        self::assertSame('ABC1234', $result['placa']);
        self::assertSame('IPVA', $result['debitos'][0]['tipo']);
        self::assertSame('1500.00', $result['debitos'][0]['valor']);
        self::assertSame('2024-01-10', $result['debitos'][0]['vencimento']);
        self::assertSame('MULTA', $result['debitos'][1]['tipo']);
        self::assertSame('300.50', $result['debitos'][1]['valor']);
        self::assertSame('2024-02-15', $result['debitos'][1]['vencimento']);
    }
}
