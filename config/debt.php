<?php

declare(strict_types=1);

return [
    'reference_date' => '2024-05-10T00:00:00Z',

    'divergence' => [
        'strategy' => 'lowest_total', //lowest_total
    ],

    'resilience' => [
        'retry' => [
            'max_attempts' => 2,
            'base_delay_ms' => 0,
            'max_delay_ms' => 0,
            'backoff_multiplier' => 2.0,
        ],
        'circuit_breaker' => [
            'enabled' => true,
            'failure_threshold' => 3,
            'cooldown_seconds' => 30,
        ],
    ],

    'rate_limit' => [
        'max_attempts' => 60,
        'decay_seconds' => 60,
    ],

    'provider_order' => [
        'provider_a',
        'provider_b',
        'provider_c',
    ],

    'provider_a' => [
        'fail' => false,
        'data' => [
            'ABC1234' => [
                [
                    'type' => 'IPVA',
                    'amount' => 1540.00,
                    'due_date' => '2024-01-10',
                ],
                [
                    'type' => 'MULTA',
                    'amount' => 300.50,
                    'due_date' => '2024-02-15',
                ],
                [
                    'type' => 'LICENCIAMENTO',
                    'amount' => 200.00,
                    'due_date' => '2024-03-20',
                ]
            ],
        ],
    ],

    'provider_b' => [
        'fail' => false,
        'data' => [
            'ABC1234' => [
                [
                    'category' => 'IPVA',
                    'value' => '1530.00',
                    'expiration' => '2024-01-10',
                ],
                [
                    'category' => 'MULTA',
                    'value' => '300.50',
                    'expiration' => '2024-02-15',
                ],
                [
                    'category' => 'LICENCIAMENTO',
                    'value' => '200.00',
                    'expiration' => '2024-03-20',
                ]
            ],
        ],
    ],

    'provider_c' => [
        'fail' => false,
        'data' => [
            'ABC1234' => [
                [
                    'type' => 'IPVA',
                    'amount' => 1590.00,
                    'due_date' => '2024-01-10',
                ],
                [
                    'type' => 'MULTA',
                    'amount' => 300.50,
                    'due_date' => '2024-02-15',
                ],
                [
                    'type' => 'LICENCIAMENTO',
                    'amount' => 200.00,
                    'due_date' => '2024-03-20',
                ]
            ],
        ],
    ],
];
