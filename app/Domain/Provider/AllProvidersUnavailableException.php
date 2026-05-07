<?php

declare(strict_types=1);

namespace App\Domain\Provider;

use RuntimeException;

final class AllProvidersUnavailableException extends RuntimeException
{
    public function __construct()
    {
        parent::__construct('All providers are unavailable');
    }
}
