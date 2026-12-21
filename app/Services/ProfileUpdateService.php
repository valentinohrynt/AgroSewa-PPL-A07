<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

final class ProfileUpdateService
{
    /**
     * Persist a profile and its login account as one atomic operation.
     *
     * User's "hashed" password cast handles a plain-text password value.
     * Omit the password key to keep the existing password unchanged.
     */
    public function update(
        User $user,
        Model $profile,
        array $profileAttributes,
        array $accountAttributes
    ): void {
        $accountAttributes = array_intersect_key(
            $accountAttributes,
            array_flip(['username', 'email', 'password'])
        );

        DB::transaction(function () use (
            $user,
            $profile,
            $profileAttributes,
            $accountAttributes
        ): void {
            $profile->update($profileAttributes);
            $user->update($accountAttributes);
        }, 3);
    }
}
