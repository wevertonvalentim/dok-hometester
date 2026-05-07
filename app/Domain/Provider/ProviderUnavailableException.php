<?php

declare(strict_types=1);

namespace App\Domain\Provider;

use RuntimeException;

final class ProviderUnavailableException extends RuntimeException
{
    public function __construct(public readonly string $provider, string $message = 'Provider unavailable')
    {
        parent::__construct($message);
    }
}
