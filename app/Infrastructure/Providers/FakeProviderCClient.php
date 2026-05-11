<?php

declare(strict_types=1);

namespace App\Infrastructure\Providers;

use App\Domain\Provider\ProviderUnavailableException;

final class FakeProviderCClient
{
    public function fetch(string $plate): string
    {
        if ($this->mustFail()) {
            throw new ProviderUnavailableException('provider_c', 'Provider C unavailable');
        }

        $data = config('debt.provider_c.data', []);
        /** @var array<int,array{type:string,amount:float|string,due_date:string}> $debts */
        $debts = $data[$plate] ?? [];

        $rows = ['vehicle;type;amount;duedate'];

        foreach ($debts as $debt) {
            $rows[] = sprintf(
                '%s;%s;%s;%s',
                $plate,
                (string) $debt['type'],
                number_format((float) $debt['amount'], 2, '.', ''),
                (string) $debt['due_date']
            );
        }

        return implode("\n", $rows);
    }

    private function mustFail(): bool
    {
        return (bool) config('debt.provider_c.fail', false);
    }
}
