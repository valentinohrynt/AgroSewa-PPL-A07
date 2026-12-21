<?php

namespace App\Policies;

use App\Models\Borrower;
use App\Models\Lender;
use App\Models\RentTransaction;
use App\Models\User;

class RentTransactionPolicy
{
    public function updateByLender(User $user, RentTransaction $transaction): bool
    {
        if ((int) $user->role_id !== 4) {
            return false;
        }

        return Lender::query()
            ->where('user_id', $user->id)
            ->whereKey($transaction->product?->lender_id)
            ->exists();
    }

    public function completeByLender(User $user, RentTransaction $transaction): bool
    {
        return $transaction->is_completed === 'no'
            && $this->updateByLender($user, $transaction);
    }

    public function cancelByLender(User $user, RentTransaction $transaction): bool
    {
        return $transaction->is_completed === 'no'
            && $this->updateByLender($user, $transaction);
    }

    public function cancelByBorrower(User $user, RentTransaction $transaction): bool
    {
        if ((int) $user->role_id !== 3 || $transaction->is_completed !== 'no') {
            return false;
        }

        return Borrower::query()
            ->where('user_id', $user->id)
            ->whereKey($transaction->borrower_id)
            ->exists();
    }
}
