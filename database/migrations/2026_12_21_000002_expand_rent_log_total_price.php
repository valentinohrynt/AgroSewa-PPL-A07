<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('rent_logs', function (Blueprint $table): void {
            $table->bigInteger('total_price')->change();
        });
    }

    public function down(): void
    {
        $minimumInteger = -2147483648;
        $maximumInteger = 2147483647;

        if (DB::table('rent_logs')
            ->where('total_price', '<', $minimumInteger)
            ->orWhere('total_price', '>', $maximumInteger)
            ->exists()) {
            throw new LogicException(
                'Cannot reduce rent_logs.total_price to INT because existing rental totals exceed the INT range.'
            );
        }

        Schema::table('rent_logs', function (Blueprint $table): void {
            $table->integer('total_price')->change();
        });
    }
};
