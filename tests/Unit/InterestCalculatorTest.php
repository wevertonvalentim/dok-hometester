<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Application\InterestCalculator;
use App\Domain\Debt\UnknownDebtTypeException;
use Carbon\CarbonImmutable;
use PHPUnit\Framework\TestCase;

final class InterestCalculatorTest extends TestCase
{
    public function test_calculates_ipva_with_cap(): void
    {
        $calculator = new InterestCalculator(CarbonImmutable::parse('2024-05-10T00:00:00Z', 'UTC'));

        $result = $calculator->calculate('IPVA', '1500.00', '2024-01-10');

        self::assertSame(121, $result['dias_atraso']);
        self::assertSame('1800.00', $result['valor_atualizado']);
    }

    public function test_calculates_multa_with_simple_interest(): void
    {
        $calculator = new InterestCalculator(CarbonImmutable::parse('2024-05-10T00:00:00Z', 'UTC'));

        $result = $calculator->calculate('MULTA', '300.50', '2024-02-15');

        self::assertSame(85, $result['dias_atraso']);
        self::assertSame('555.93', $result['valor_atualizado']);
    }

    public function test_calculates_multa_using_ipva_as_interest_base_when_informed(): void
    {
        $calculator = new InterestCalculator(CarbonImmutable::parse('2024-05-10T00:00:00Z', 'UTC'));

        $result = $calculator->calculate('MULTA', '300.50', '2024-02-15', '1500.00');

        self::assertSame(85, $result['dias_atraso']);
        self::assertSame('1575.50', $result['valor_atualizado']);
    }

    public function test_not_due_keeps_original_amount(): void
    {
        $calculator = new InterestCalculator(CarbonImmutable::parse('2024-05-10T00:00:00Z', 'UTC'));

        $result = $calculator->calculate('IPVA', '100.00', '2024-06-10');

        self::assertSame(0, $result['dias_atraso']);
        self::assertSame('100.00', $result['valor_atualizado']);
    }

    public function test_unknown_type_throws_exception(): void
    {
        $this->expectException(UnknownDebtTypeException::class);

        $calculator = new InterestCalculator(CarbonImmutable::parse('2024-05-10T00:00:00Z', 'UTC'));
        $calculator->calculate('LICENCIAMENTO', '100.00', '2024-02-01');
    }
}
