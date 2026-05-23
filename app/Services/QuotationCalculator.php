<?php

namespace App\Services;

use Carbon\CarbonImmutable;
use InvalidArgumentException;

class QuotationCalculator
{
    private const int FIXED_RATE = 3;

    public function calculate(array $ages, string $startDate, string $endDate): float
    {
        $tripLength = $this->tripLength($startDate, $endDate);

        $total = 0.0;

        foreach ($ages as $age) {
            $total += self::FIXED_RATE * $this->ageLoad((int) $age) * $tripLength;
        }

        return round($total, 2);
    }

    private function tripLength(string $startDate, string $endDate): int
    {
        $start = CarbonImmutable::parse($startDate);
        $end = CarbonImmutable::parse($endDate);

        return (int) $start->diffInDays($end) + 1;
    }

    private function ageLoad(int $age): float
    {
        if ($age >= 18 && $age <= 30) {
            return 0.6;
        }

        if ($age >= 31 && $age <= 40) {
            return 0.7;
        }

        if ($age >= 41 && $age <= 50) {
            return 0.8;
        }

        if ($age >= 51 && $age <= 60) {
            return 0.9;
        }

        if ($age >= 61 && $age <= 70) {
            return 1.0;
        }

        throw new InvalidArgumentException("Age {$age} is outside the supported range.");
    }
}
