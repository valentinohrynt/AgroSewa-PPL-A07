<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('rent_transactions', function (Blueprint $table) {
            $table->index(
                ['product_id', 'is_completed', 'rent_date', 'return_date'],
                'rent_transactions_product_status_dates_idx'
            );
            $table->index(
                ['borrower_id', 'is_completed'],
                'rent_transactions_borrower_status_idx'
            );
        });

        Schema::table('equipment_requests', function (Blueprint $table) {
            $table->index(
                ['is_approved', 'lender_id'],
                'equipment_requests_status_lender_idx'
            );
        });

    }

    public function down(): void
    {

        Schema::table('equipment_requests', function (Blueprint $table) {
            $table->dropIndex('equipment_requests_status_lender_idx');
        });

        Schema::table('rent_transactions', function (Blueprint $table) {
            $table->dropIndex('rent_transactions_borrower_status_idx');
            $table->dropIndex('rent_transactions_product_status_dates_idx');
        });
    }
};
