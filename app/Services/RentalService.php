<?php

namespace App\Services;

use App\Models\Borrower;
use App\Models\Lender;
use App\Models\Product;
use App\Models\RentLog;
use App\Models\RentTransaction;
use App\Support\RentalPricing;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

final class RentalService
{
    public function book(
        Borrower $borrower,
        int $productId,
        string $rentDate,
        string $returnDate
    ): ?RentTransaction {
        return DB::transaction(function () use ($borrower, $productId, $rentDate, $returnDate) {
            $product = Product::query()
                ->where('lender_id', $borrower->lender_id)
                ->lockForUpdate()
                ->findOrFail($productId);

            $hasOverlap = RentTransaction::query()
                ->where('product_id', $product->id)
                ->where('is_completed', 'no')
                ->where('rent_date', '<=', $returnDate)
                ->where('return_date', '>=', $rentDate)
                ->exists();

            if ($hasOverlap) {
                return null;
            }

            $transaction = RentTransaction::create([
                'borrower_id' => $borrower->id,
                'product_id' => $product->id,
                'rent_date' => $rentDate,
                'return_date' => $returnDate,
                'daily_price' => (int) $product->price,
                'is_completed' => 'no',
            ]);

            $this->refreshProductAvailability($product);

            return $transaction;
        }, 3);
    }

    public function updateSchedule(
        Lender $lender,
        int $transactionId,
        string $rentDate,
        string $returnDate
    ): bool {
        return DB::transaction(function () use ($lender, $transactionId, $rentDate, $returnDate) {
            // Read the immutable product reference first, then lock in the
            // same product -> transaction order used by booking.
            $initialTransaction = RentTransaction::query()
                ->whereKey($transactionId)
                ->firstOrFail();

            $product = Product::query()
                ->where('lender_id', $lender->id)
                ->lockForUpdate()
                ->findOrFail($initialTransaction->product_id);

            $transaction = RentTransaction::query()
                ->whereKey($transactionId)
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless(
                (int) $transaction->product_id === (int) $product->id
                && $transaction->is_completed === 'no',
                409,
                'Transaksi ini sudah tidak aktif atau alatnya berubah.'
            );

            $hasOverlap = RentTransaction::query()
                ->where('product_id', $product->id)
                ->where('is_completed', 'no')
                ->where('id', '!=', $transaction->id)
                ->where('rent_date', '<=', $returnDate)
                ->where('return_date', '>=', $rentDate)
                ->exists();

            if ($hasOverlap) {
                return false;
            }

            $transaction->update([
                'rent_date' => $rentDate,
                'return_date' => $returnDate,
            ]);

            $this->refreshProductAvailability($product);

            return true;
        }, 3);
    }

    public function cancelByBorrower(Borrower $borrower, int $transactionId): void
    {
        DB::transaction(function () use ($borrower, $transactionId): void {
            $initialTransaction = RentTransaction::query()
                ->where('borrower_id', $borrower->id)
                ->whereKey($transactionId)
                ->firstOrFail();

            $product = Product::query()
                ->where('lender_id', $borrower->lender_id)
                ->lockForUpdate()
                ->findOrFail($initialTransaction->product_id);

            $transaction = RentTransaction::query()
                ->where('borrower_id', $borrower->id)
                ->whereKey($transactionId)
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless(
                (int) $transaction->product_id === (int) $product->id
                && $transaction->is_completed === 'no',
                409,
                'Transaksi ini sudah tidak aktif atau alatnya berubah.'
            );

            $rentDate = Carbon::parse($transaction->rent_date)->startOfDay();
            abort_if(
                now()->greaterThanOrEqualTo($rentDate->copy()->subDay()),
                422,
                'Pembatalan hanya dapat dilakukan paling lambat satu hari sebelum tanggal mulai penyewaan.'
            );

            $this->cancelAndLog($transaction, $product);
        }, 3);
    }

    public function cancelByLender(Lender $lender, int $transactionId): void
    {
        DB::transaction(function () use ($lender, $transactionId): void {
            $initialTransaction = RentTransaction::query()
                ->whereKey($transactionId)
                ->firstOrFail();

            $product = Product::query()
                ->where('lender_id', $lender->id)
                ->lockForUpdate()
                ->findOrFail($initialTransaction->product_id);

            $transaction = RentTransaction::query()
                ->whereKey($transactionId)
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless(
                (int) $transaction->product_id === (int) $product->id
                && $transaction->is_completed === 'no',
                409,
                'Transaksi ini sudah tidak aktif atau alatnya berubah.'
            );

            $this->cancelAndLog($transaction, $product);
        }, 3);
    }

    public function completeByLender(Lender $lender, int $transactionId): void
    {
        DB::transaction(function () use ($lender, $transactionId): void {
            $initialTransaction = RentTransaction::query()
                ->whereKey($transactionId)
                ->firstOrFail();

            $product = Product::query()
                ->where('lender_id', $lender->id)
                ->lockForUpdate()
                ->findOrFail($initialTransaction->product_id);

            $transaction = RentTransaction::query()
                ->with('borrower')
                ->whereKey($transactionId)
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless(
                (int) $transaction->product_id === (int) $product->id
                && $transaction->is_completed === 'no',
                409,
                'Transaksi ini sudah tidak aktif atau alatnya berubah.'
            );
            abort_unless($transaction->borrower, 409, 'Data petani pada transaksi tidak ditemukan.');

            $totalPrice = $this->totalPrice($transaction);

            $transaction->update(['is_completed' => 'yes']);
            $product->utilization = (float) $product->utilization
                + (float) $transaction->borrower->land_area;
            $this->refreshProductAvailability($product);

            RentLog::firstOrCreate(
                ['rent_transaction_id' => $transaction->id],
                [
                    'total_price' => $totalPrice,
                    'actual_return_date' => now(),
                ]
            );
        }, 3);
    }

    private function cancelAndLog(RentTransaction $transaction, Product $product): void
    {
        $totalPrice = $this->totalPrice($transaction);
        $transaction->update(['is_completed' => 'cancelled']);

        $this->refreshProductAvailability($product);

        RentLog::firstOrCreate(
            ['rent_transaction_id' => $transaction->id],
            [
                'total_price' => $totalPrice,
                'actual_return_date' => now(),
            ]
        );
    }

    private function totalPrice(RentTransaction $transaction): int
    {
        abort_if((int) $transaction->daily_price < 1, 409, 'Harga transaksi tidak valid.');

        return RentalPricing::calculateTotal(
            (int) $transaction->daily_price,
            $transaction->rent_date,
            $transaction->return_date
        );
    }

    private function refreshProductAvailability(Product $product): void
    {
        $today = now()->toDateString();

        $product->is_rented = RentTransaction::query()
            ->where('product_id', $product->id)
            ->where('is_completed', 'no')
            ->where('rent_date', '<=', $today)
            ->where('return_date', '>=', $today)
            ->exists() ? 'yes' : 'no';

        $product->save();
    }
}
