<?php

namespace App\Policies;

use App\Models\EquipmentRequest;
use App\Models\User;

class EquipmentRequestPolicy
{
    public function viewAny(User $user): bool
    {
        return (int) $user->role_id === 2;
    }

    public function review(User $user, EquipmentRequest $equipmentRequest): bool
    {
        return (int) $user->role_id === 2
            && $equipmentRequest->is_approved === 'process';
    }
}
