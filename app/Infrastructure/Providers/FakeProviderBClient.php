<?php

declare(strict_types=1);

namespace App\Infrastructure\Providers;

use App\Domain\Provider\ProviderUnavailableException;

final class FakeProviderBClient
{
    public function fetch(string $plate): string
    {
        if ($this->mustFail()) {
            throw new ProviderUnavailableException('provider_b', 'Provider B unavailable');
        }

        $data = config('debt.provider_b.data', []);
        $debts = $data[$plate] ?? [];

        if ($debts === []) {
            return sprintf('<response><plate>%s</plate><debts/></response>', $plate);
        }

        $items = '';
        foreach ($debts as $debt) {
            $items .= sprintf(
                '<debt><category>%s</category><value>%s</value><expiration>%s</expiration></debt>',
                $debt['category'],
                $debt['value'],
                $debt['expiration']
            );
        }

        return sprintf('<response><plate>%s</plate><debts>%s</debts></response>', $plate, $items);
    }

    private function mustFail(): bool
    {
        return (bool) config('debt.provider_b.fail', false);
    }
}
