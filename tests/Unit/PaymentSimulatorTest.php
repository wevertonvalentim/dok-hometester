<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Application\PaymentSimulator;
use PHPUnit\Framework\TestCase;

final class PaymentSimulatorTest extends TestCase
{
    public function test_simulates_pix_boleto_and_credit_card(): void
    {
        $simulator = new PaymentSimulator();

        $result = $simulator->simulate('2355.93');

        self::assertSame('2238.13', $result['pix']['total_com_desconto']);
        self::assertSame('2357.93', $result['boleto']['total_com_acrescimo']);
        self::assertSame('2355.93', $result['cartao_credito']['parcelas'][0]['valor_parcela']);
        self::assertSame('427.72', $result['cartao_credito']['parcelas'][1]['valor_parcela']);
        self::assertSame('229.67', $result['cartao_credito']['parcelas'][2]['valor_parcela']);
    }
}
