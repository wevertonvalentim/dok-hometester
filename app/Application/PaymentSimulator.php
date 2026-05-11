<?php

declare(strict_types=1);

namespace App\Application;

use App\Support\Decimal;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;

final class PaymentSimulator
{
    private const CREDIT_INTEREST_RATE = '0.025';

    public function simulate(string $baseAmount): array
    {
        $base = Decimal::of($baseAmount);

        return [
            'pix' => [
                'total_com_desconto' => Decimal::money($base->multipliedBy('0.95')),
            ],
            'boleto' => [
                'total_com_acrescimo' => Decimal::money($base->plus('2')),
            ],
            'cartao_credito' => [
                'parcelas' => [
                    [
                        'quantidade' => 1,
                        'valor_parcela' => Decimal::money($base),
                    ],
                    [
                        'quantidade' => 6,
                        'valor_parcela' => $this->priceInstallment($base, 6),
                    ],
                    [
                        'quantidade' => 12,
                        'valor_parcela' => $this->priceInstallment($base, 12),
                    ],
                ],
            ],
        ];
    }

    private function priceInstallment(BigDecimal $base, int $months): string
    {
        $i = Decimal::of(self::CREDIT_INTEREST_RATE);
        $onePlusRatePowN = $this->pow(Decimal::of('1')->plus($i), $months);

        $numerator = $base->multipliedBy($i)->multipliedBy($onePlusRatePowN);
        $denominator = $onePlusRatePowN->minus('1');

        return (string) $numerator
            ->dividedBy($denominator, 10, RoundingMode::HALF_UP)
            ->toScale(2, RoundingMode::HALF_UP);
    }

    private function pow(BigDecimal $base, int $exponent): BigDecimal
    {
        $result = Decimal::of('1');

        for ($i = 0; $i < $exponent; $i++) {
            $result = $result->multipliedBy($base);
        }

        return $result;
    }
}
