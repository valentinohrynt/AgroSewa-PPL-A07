<?php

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

        // Preserve the price currently used by the application for existing transactions.
        DB::table('rent_transactions')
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
