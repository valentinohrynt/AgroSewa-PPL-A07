<?php

namespace App\\Support;

use Carbon\\CarbonImmutable;
use InvalidArgumentException;

final class RentalPricing
{
    /**
     * Calculate the rental total using the application's inclusive-day rule.
     *
     * The first and last rental dates are both billable.
     */
    public static function calculateTotal(int $dailyPrice, string $rentDate, string $returnDate): int
    {
        $start = CarbonImmutable::parse($rentDate)->startOfDay();
        $end = CarbonImmutable::parse($returnDate)->startOfDay();

        if ($end->lessThan($start)) {
            throw new InvalidArgumentException('Return date cannot be earlier than rent date.');
        }

        $billableDays = (int) $start->diffInDays($end) + 1;

        return $dailyPrice * $billableDays;
    }
}
