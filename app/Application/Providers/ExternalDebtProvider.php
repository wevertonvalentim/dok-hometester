<?php

declare(strict_types=1);

namespace App\Application\Providers;

interface ExternalDebtProvider
{
    /**
     * @return array{placa:string,debitos:array<int,array{tipo:string,valor:string,vencimento:string}>}
     */
    public function fetchDebts(string $plate): array;

    public function name(): string;
}
