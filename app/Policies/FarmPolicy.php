<?php

namespace App\Policies;

use App\Models\Farm;
use App\Models\User;

class FarmPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Farm $farm): bool
    {
        if ($user->isAdmin() || $farm->owner_id === $user->id) {
            return true;
        }

        return $user->isTeknisi()
            && $farm->devices()->where('technician_id', $user->id)->exists();
    }

    public function create(User $user): bool
    {
        return $user->canManageOperationalData();
    }

    public function update(User $user, Farm $farm): bool
    {
        return $user->isAdmin() || $farm->owner_id === $user->id;
    }

    public function delete(User $user, Farm $farm): bool
    {
        return $this->update($user, $farm);
    }
}
