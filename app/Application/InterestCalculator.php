<?php

declare(strict_types=1);

namespace App\Application;

use App\Domain\Debt\DebtType;
use App\Domain\Debt\UnknownDebtTypeException;
use App\Support\Decimal;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Carbon\CarbonImmutable;

final class InterestCalculator
{
    public function __construct(private readonly CarbonImmutable $referenceDate)
    {
    }

    public function calculate(string $type, string $originalAmount, string $dueDate, ?string $interestBaseAmount = null): array
    {
        if (! DebtType::isKnown($type)) {
            throw new UnknownDebtTypeException($type);
        }

        $due = CarbonImmutable::parse($dueDate, 'UTC')->startOfDay();
        $daysLate = (int) $due->diffInDays($this->referenceDate, false);

        if ($daysLate <= 0) {
            return [
                'dias_atraso' => 0,
                'valor_atualizado' => Decimal::money(Decimal::of($originalAmount)),
            ];
        }

        $original = Decimal::of($originalAmount);
        $interestBase = Decimal::of($interestBaseAmount ?? $originalAmount);
        $interest = match ($type) {
            DebtType::IPVA => $this->ipvaInterest($original, $daysLate),
            DebtType::MULTA => $this->multaInterest($interestBase, $daysLate),
            DebtType::LICENCIAMENTO => $this->licenciamentoInterest($original, $daysLate),
            default => throw new UnknownDebtTypeException($type),
        };

        return [
            'dias_atraso' => $daysLate,
            'valor_atualizado' => Decimal::money($original->plus($interest)),
        ];
    }

    private function ipvaInterest(BigDecimal $original, int $daysLate): BigDecimal
    {
        $interest = $original->multipliedBy('0.0033')->multipliedBy($daysLate);
        $cap = $original->multipliedBy('0.20');

        return $interest->isGreaterThan($cap) ? $cap : $interest;
    }

    private function multaInterest(BigDecimal $original, int $daysLate): BigDecimal
    {
        return $original
            ->multipliedBy('0.01')
            ->multipliedBy($daysLate)
            ->toScale(2, RoundingMode::HALF_UP);
    }

    private function licenciamentoInterest(BigDecimal $original, int $daysLate): BigDecimal
    {
        $interest = $original->multipliedBy('0.002')->multipliedBy($daysLate);
        $cap = $original->multipliedBy('0.10');

        return $interest->isGreaterThan($cap) ? $cap : $interest;
    }
}
