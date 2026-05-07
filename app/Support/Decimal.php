<?php

declare(strict_types=1);

namespace App\Support;

use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;

final class Decimal
{
    public static function of(string|int|float $value): BigDecimal
    {
        return BigDecimal::of((string) $value);
    }

    public static function money(BigDecimal $value): string
    {
        return (string) $value->toScale(2, RoundingMode::HALF_UP);
    }

    public static function sumMoney(array $values): string
    {
        $sum = self::of('0');

        foreach ($values as $value) {
            $sum = $sum->plus(self::of((string) $value));
        }

        return self::money($sum);
    }
}
