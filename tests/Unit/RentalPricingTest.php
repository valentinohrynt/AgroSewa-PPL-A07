<?php

namespace Tests\\Unit;

use App\\Support\\RentalPricing;
use InvalidArgumentException;
use PHPUnit\\Framework\\Attributes\\DataProvider;
use PHPUnit\\Framework\\TestCase;

class RentalPricingTest extends TestCase
{
    #[DataProvider('rentalPeriods')]
    public function test_it_calculates_price_for_inclusive_rental_days(
        int $dailyPrice,
        string $rentDate,
        string $returnDate,
        int $expectedTotal
    ): void {
        self::assertSame(
            $expectedTotal,
            RentalPricing::calculateTotal($dailyPrice, $rentDate, $returnDate)
        );
    }

    public static function rentalPeriods(): array
    {
        return [
            'same day is one billable day' => [10000, '2026-12-21', '2026-12-21', 10000],
            'two dates are two billable days' => [10000, '2026-12-21', '2026-12-22', 20000],
            'three dates are three billable days' => [12500, '2026-12-21', '2026-12-23', 37500],
        ];
    }

    public function test_it_rejects_a_return_date_before_the_rent_date(): void
    {
        $this->expectException(InvalidArgumentException::class);

        RentalPricing::calculateTotal(10000, '2026-12-22', '2026-12-21');
    }
}
