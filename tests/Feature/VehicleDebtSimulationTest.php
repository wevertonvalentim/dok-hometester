<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

final class VehicleDebtSimulationTest extends TestCase
{
    public function test_returns_expected_payload_for_sample_plate(): void
    {
        config([
            'debt.provider_a.fail' => false,
            'debt.provider_b.fail' => false,
        ]);

        $response = $this->postJson('/api/veiculos/debitos', [
            'placa' => 'ABC1234',
        ]);

        $response
            ->assertOk()
            ->assertJsonPath('placa', 'ABC1234')
            ->assertJsonPath('resumo.total_original', '1840.50')
            ->assertJsonPath('resumo.total_atualizado', '3457.50')
            ->assertJsonPath('pagamentos.opcoes.0.tipo', 'TOTAL')
            ->assertJsonPath('pagamentos.opcoes.0.pix.total_com_desconto', '3284.63')
            ->assertJsonPath('pagamentos.opcoes.0.boleto.total_com_acrescimo', '3459.50');
    }

    public function test_fallbacks_to_provider_b_when_provider_a_fails(): void
    {
        config([
            'debt.provider_a.fail' => true,
            'debt.provider_b.fail' => false,
            'debt.provider_c.fail' => false,
        ]);

        $response = $this->postJson('/api/veiculos/debitos', [
            'placa' => 'ABC1234',
        ]);

        $response->assertOk()->assertJsonPath('placa', 'ABC1234');
    }

    public function test_fallbacks_to_provider_c_when_provider_a_and_b_fail(): void
    {
        config([
            'debt.provider_order' => ['provider_a', 'provider_b', 'provider_c'],
            'debt.provider_a.fail' => true,
            'debt.provider_b.fail' => true,
            'debt.provider_c.fail' => false,
            'debt.provider_c.data.ABC1234' => [
                [
                    'type' => 'IPVA',
                    'amount' => 1500,
                    'due_date' => '2024-01-10',
                ],
                [
                    'type' => 'MULTA',
                    'amount' => 300.50,
                    'due_date' => '2024-02-15',
                ],
            ],
        ]);

        $response = $this->postJson('/api/veiculos/debitos', [
            'placa' => 'ABC1234',
        ]);

        $response
            ->assertOk()
            ->assertJsonPath('placa', 'ABC1234')
            ->assertJsonPath('resumo.total_original', '1800.50');
    }

    public function test_returns_503_when_all_providers_fail(): void
    {
        config([
            'debt.provider_a.fail' => true,
            'debt.provider_b.fail' => true,
            'debt.provider_c.fail' => true,
        ]);

        $response = $this->postJson('/api/veiculos/debitos', [
            'placa' => 'ABC1234',
        ]);

        $response->assertStatus(503)->assertExactJson([
            'error' => 'all_providers_unavailable',
        ]);
    }

    public function test_returns_422_for_unknown_debt_type(): void
    {
        config([
            'debt.provider_a.fail' => false,
            'debt.provider_a.data.ABC1234' => [
                [
                    'type' => 'LICENCIAMENTO',
                    'amount' => 250.00,
                    'due_date' => '2024-01-01',
                ],
            ],
        ]);

        $response = $this->postJson('/api/veiculos/debitos', [
            'placa' => 'ABC1234',
        ]);

        $response->assertStatus(422)->assertExactJson([
            'error' => 'unknown_debt_type',
            'type' => 'LICENCIAMENTO',
        ]);
    }

    public function test_returns_empty_debts_when_provider_has_no_data(): void
    {
        config([
            'debt.provider_a.fail' => true,
            'debt.provider_b.fail' => false,
            'debt.provider_b.data.XYZ9999' => [],
        ]);

        $response = $this->postJson('/api/veiculos/debitos', [
            'placa' => 'XYZ9999',
        ]);

        $response
            ->assertOk()
            ->assertJsonPath('debitos', [])
            ->assertJsonPath('resumo.total_atualizado', '0.00')
            ->assertJsonPath('pagamentos.opcoes.0.valor_base', '0.00');
    }

    public function test_returns_400_for_invalid_plate(): void
    {
        $response = $this->postJson('/api/veiculos/debitos', [
            'placa' => 'ABC-1234',
        ]);

        $response->assertStatus(400)->assertExactJson([
            'error' => 'invalid_plate',
        ]);
    }

    public function test_rejects_unknown_json_fields(): void
    {
        $response = $this->postJson('/api/veiculos/debitos', [
            'placa' => 'ABC1234',
            'foo' => 'bar',
        ]);

        $response->assertStatus(400)->assertExactJson([
            'error' => 'unknown_fields',
        ]);
    }

    public function test_returns_429_when_rate_limit_is_exceeded(): void
    {
        config([
            'debt.provider_a.fail' => false,
            'debt.provider_b.fail' => false,
            'debt.rate_limit.max_attempts' => 2,
            'debt.rate_limit.decay_seconds' => 60,
        ]);

        $this->withServerVariables(['REMOTE_ADDR' => '10.10.10.10'])
            ->postJson('/api/veiculos/debitos', ['placa' => 'ABC1234'])
            ->assertOk();

        $this->withServerVariables(['REMOTE_ADDR' => '10.10.10.10'])
            ->postJson('/api/veiculos/debitos', ['placa' => 'ABC1234'])
            ->assertOk();

        $this->withServerVariables(['REMOTE_ADDR' => '10.10.10.10'])
            ->postJson('/api/veiculos/debitos', ['placa' => 'ABC1234'])
            ->assertStatus(429)
            ->assertJson([
                'error' => 'too_many_requests',
            ]);
    }

    public function test_divergence_policy_chooses_provider_with_lowest_total_value(): void
    {
        Cache::flush();

        config([
            'debt.divergence.strategy' => 'lowest_total',
            'debt.provider_a.fail' => false,
            'debt.provider_b.fail' => false,
            'debt.provider_a.data.DVG1234' => [
                [
                    'type' => 'IPVA',
                    'amount' => 2000.00,
                    'due_date' => '2024-01-10',
                ],
                [
                    'type' => 'MULTA',
                    'amount' => 400.00,
                    'due_date' => '2024-02-15',
                ],
            ],
            'debt.provider_b.data.DVG1234' => [
                [
                    'category' => 'IPVA',
                    'value' => '1000.00',
                    'expiration' => '2024-01-10',
                ],
                [
                    'category' => 'MULTA',
                    'value' => '100.00',
                    'expiration' => '2024-02-15',
                ],
            ],
        ]);

        $response = $this->postJson('/api/veiculos/debitos', [
            'placa' => 'DVG1234',
        ]);

        $response
            ->assertOk()
            ->assertJsonPath('resumo.total_original', '1100.00')
            ->assertJsonPath('debitos.0.valor_original', '1000.00')
            ->assertJsonPath('debitos.1.valor_original', '100.00');
    }

    public function test_circuit_breaker_keeps_provider_open_during_cooldown(): void
    {
        Cache::flush();

        config([
            'debt.resilience.retry.max_attempts' => 1,
            'debt.resilience.circuit_breaker.enabled' => true,
            'debt.resilience.circuit_breaker.failure_threshold' => 1,
            'debt.resilience.circuit_breaker.cooldown_seconds' => 120,
            'debt.provider_a.data.CIR1234' => [
                [
                    'type' => 'IPVA',
                    'amount' => 1500.00,
                    'due_date' => '2024-01-10',
                ],
            ],
            'debt.provider_b.data.CIR1234' => [
                [
                    'category' => 'IPVA',
                    'value' => '900.00',
                    'expiration' => '2024-01-10',
                ],
            ],
            'debt.provider_a.fail' => true,
            'debt.provider_b.fail' => false,
        ]);

        $firstResponse = $this->postJson('/api/veiculos/debitos', [
            'placa' => 'CIR1234',
        ]);

        $firstResponse
            ->assertOk()
            ->assertJsonPath('resumo.total_original', '900.00');

        config([
            'debt.provider_a.fail' => false,
            'debt.provider_b.fail' => false,
        ]);

        $secondResponse = $this->postJson('/api/veiculos/debitos', [
            'placa' => 'CIR1234',
        ]);

        $secondResponse
            ->assertOk()
            ->assertJsonPath('resumo.total_original', '900.00');
    }
}
