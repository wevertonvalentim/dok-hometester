<?php

declare(strict_types=1);

namespace App\Support;

final class PlateMasker
{
    public static function mask(string $plate): string
    {
        if (strlen($plate) < 4) {
            return '***';
        }

        return substr($plate, 0, 3).'****';
    }
}
