<?php

declare(strict_types=1);

namespace App\Infrastructure\Providers;

use App\Domain\Provider\ProviderUnavailableException;

final class FakeProviderAClient
{
    public function fetch(string $plate): string
    {
        if ($this->mustFail()) {
            throw new ProviderUnavailableException('provider_a', 'Provider A timeout');
        }

        $data = config('debt.provider_a.data', []);
        $debts = $data[$plate] ?? [];

        return json_encode([
            'vehicle' => $plate,
            'debts' => $debts,
        ], JSON_THROW_ON_ERROR);
    }

    private function mustFail(): bool
    {
        return (bool) config('debt.provider_a.fail', false);
    }
}
