<?php

use Carbon\CarbonImmutable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('rent_transactions', function (Blueprint $table) {
            $table->integer('daily_price')->default(0)->after('return_date');
        });

        // For historical completed/cancelled rentals, derive the agreed daily
        // value from the amount already recorded in the immutable rent log.
        DB::table('rent_logs')
            ->join('rent_transactions', 'rent_transactions.id', '=', 'rent_logs.rent_transaction_id')
            ->select([
                'rent_logs.id as rent_log_id',
                'rent_transactions.id as transaction_id',
                'rent_logs.total_price',
                'rent_transactions.rent_date',
                'rent_transactions.return_date',
            ])
            ->orderBy('rent_logs.id')
            ->chunkById(500, function ($logs): void {
                foreach ($logs as $log) {
                    $billableDays = (int) CarbonImmutable::parse($log->rent_date)
                        ->diffInDays(CarbonImmutable::parse($log->return_date)) + 1;

                    $totalPrice = (int) $log->total_price;

                    if (
                        $billableDays > 0
                        && $totalPrice > 0
                        && $totalPrice % $billableDays === 0
                    ) {
                        DB::table('rent_transactions')
                            ->where('id', $log->transaction_id)
                            ->update(['daily_price' => intdiv($totalPrice, $billableDays)]);
                    }
                }
            }, 'rent_logs.id', 'rent_log_id');

        // Pending rentals (and legacy rows without a usable rent log) fall
        // back to the product price available at migration time.
        DB::table('rent_transactions')
            ->where('daily_price', 0)
            ->select(['id', 'product_id'])
            ->orderBy('id')
            ->chunkById(500, function ($transactions): void {
                $prices = DB::table('products')
                    ->whereIn('id', $transactions->pluck('product_id'))
                    ->pluck('price', 'id');

                foreach ($transactions as $transaction) {
                    $dailyPrice = $prices->get($transaction->product_id);

                    if ($dailyPrice !== null) {
                        DB::table('rent_transactions')
                            ->where('id', $transaction->id)
                            ->update(['daily_price' => (int) $dailyPrice]);
                    }
                }
            });
    }

    public function down(): void
    {
        Schema::table('rent_transactions', function (Blueprint $table) {
            $table->dropColumn('daily_price');
        });
    }
};
