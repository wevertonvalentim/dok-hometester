<?php

declare(strict_types=1);

namespace App\Domain\Debt;

final class DebtType
{
    public const IPVA = 'IPVA';
    public const MULTA = 'MULTA';
    public const LICENCIAMENTO = 'LICENCIAMENTO';

    public static function known(): array
    {
        return [self::IPVA, self::MULTA, self::LICENCIAMENTO];
    }

    public static function isKnown(string $type): bool
    {
        return in_array($type, self::known(), true);
    }
}
