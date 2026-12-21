<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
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
        Schema::table('rent_logs', function (Blueprint $table): void {
            $table->integer('total_price')->change();
        });
    }
};
