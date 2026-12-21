<?php

namespace App\\Console\\Commands;

use App\\Models\\Product;
use App\\Models\\RentTransaction;
use Illuminate\\Console\\Command;
use Illuminate\\Support\\Facades\\DB;

class UpdateIsRentedCommand extends Command
{
    protected $signature = 'app:update-is-rented-command';

    protected $description = 'Recalculate equipment rental availability from active rental dates';

    public function handle(): int
    {
        $today = now()->toDateString();

        DB::transaction(function () use ($today): void {
            // Reset stale flags first, then mark only products with an active
            // transaction whose inclusive rental period contains today.
            Product::query()->update(['is_rented' => 'no']);

            $activeProductIds = RentTransaction::query()
                ->select('product_id')
                ->where('is_completed', 'no')
                ->where('rent_date', '<=', $today)
                ->where('return_date', '>=', $today);

            Product::query()
                ->whereIn('id', $activeProductIds)
                ->update(['is_rented' => 'yes']);
        });

        $this->info('Equipment availability was recalculated.');

        return self::SUCCESS;
    }
}
