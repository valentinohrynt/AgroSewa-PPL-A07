<?php

namespace App\Policies;

use App\Models\Lender;
use App\Models\Product;
use App\Models\User;

class ProductPolicy
{
    public function update(User $user, Product $product): bool
    {
        if ((int) $user->role_id !== 4) {
            return false;
        }

        return Lender::query()
            ->where('user_id', $user->id)
            ->whereKey($product->lender_id)
            ->exists();
    }

    public function delete(User $user, Product $product): bool
    {
        return $this->update($user, $product)
            && !$product->rentTransactions()->where('is_completed', 'no')->exists();
    }
}
