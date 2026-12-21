<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('borrowers', function (Blueprint $table): void {
            $table->index(['lender_id', 'name'], 'borrowers_lender_name_idx');
        });

        Schema::table('products', function (Blueprint $table): void {
            $table->index(['lender_id', 'name'], 'products_lender_name_idx');
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->index('created_at', 'users_created_at_idx');
        });

        Schema::table('rent_transactions', function (Blueprint $table): void {
            $table->index(
                ['is_completed', 'created_at'],
                'rent_transactions_status_created_at_idx'
            );
        });

        Schema::table('rent_logs', function (Blueprint $table): void {
            $table->index(
                ['actual_return_date', 'rent_transaction_id'],
                'rent_logs_return_transaction_idx'
            );
            $table->index(
                ['created_at', 'rent_transaction_id'],
                'rent_logs_created_transaction_idx'
            );
        });

        Schema::table('equipment_request_logs', function (Blueprint $table): void {
            $table->index(
                ['created_at', 'equipment_request_id'],
                'equipment_request_logs_created_request_idx'
            );
        });
    }

    public function down(): void
    {
        Schema::table('equipment_request_logs', function (Blueprint $table): void {
            $table->dropIndex('equipment_request_logs_created_request_idx');
        });

        Schema::table('rent_logs', function (Blueprint $table): void {
            $table->dropIndex('rent_logs_created_transaction_idx');
            $table->dropIndex('rent_logs_return_transaction_idx');
        });

        Schema::table('rent_transactions', function (Blueprint $table): void {
            $table->dropIndex('rent_transactions_status_created_at_idx');
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->dropIndex('users_created_at_idx');
        });

        Schema::table('products', function (Blueprint $table): void {
            $table->dropIndex('products_lender_name_idx');
        });

        Schema::table('borrowers', function (Blueprint $table): void {
            $table->dropIndex('borrowers_lender_name_idx');
        });
    }
};
