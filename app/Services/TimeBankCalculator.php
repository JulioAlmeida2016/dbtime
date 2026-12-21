<?php

namespace App\Services;

use DateInterval;
use DateTimeImmutable;
use InvalidArgumentException;

/** Pure calculation service: no framework, database, or UI dependencies. */
final class TimeBankCalculator
{
    /**
     * Calculate worked minutes and bank credit.
     * Every worked minute receives the 100% credit rule, regardless of weekday or holiday.
     *
     * @param list<string> $holidayDates Kept for backward-compatible calls; no longer affects the credit rate.
     * @return array{worked_minutes:int, overtime_minutes:int, credit_minutes:int,
     *     days_equivalent:float, segments:list<array{date:string,worked_minutes:int,
     *     overtime_minutes:int,rate_numerator:int,rate_denominator:int,credit_minutes:int}>}
     */
    public function calculate(DateTimeImmutable $start, DateTimeImmutable $end, array $holidayDates = [], array $policy = []): array
    {
        if ($end <= $start) {
            throw new InvalidArgumentException('O horário final deve ser posterior ao inicial.');
        }

        $creditNumerator = (int) ($policy['credit_numerator'] ?? 2);
        $creditDenominator = (int) ($policy['credit_denominator'] ?? 1);
        $minutesPerDay = (int) ($policy['minutes_per_day'] ?? 480);
        $segments = [];
        $workedTotal = $overtimeTotal = $creditTotal = 0;
        $cursor = $start;

        while ($cursor < $end) {
            $midnight = $cursor->setTime(0, 0)->add(new DateInterval('P1D'));
            $segmentEnd = $end < $midnight ? $end : $midnight;
            $worked = intdiv($segmentEnd->getTimestamp() - $cursor->getTimestamp(), 60);
            $date = $cursor->format('Y-m-d');
            $overtime = $worked;
            $numerator = $creditNumerator;
            $denominator = $creditDenominator;

            // Round half-up to the nearest minute, keeping the ledger integral.
            $credit = intdiv(($overtime * $numerator * 2) + $denominator, 2 * $denominator);
            $segments[] = [
                'date' => $date,
                'worked_minutes' => $worked,
                'overtime_minutes' => $overtime,
                'rate_numerator' => $numerator,
                'rate_denominator' => $denominator,
                'credit_minutes' => $credit,
            ];
            $workedTotal += $worked;
            $overtimeTotal += $overtime;
            $creditTotal += $credit;
            $cursor = $segmentEnd;
        }

        return [
            'worked_minutes' => $workedTotal,
            'overtime_minutes' => $overtimeTotal,
            'credit_minutes' => $creditTotal,
            'days_equivalent' => round($creditTotal / $minutesPerDay, 4),
            'segments' => $segments,
        ];
    }
}
