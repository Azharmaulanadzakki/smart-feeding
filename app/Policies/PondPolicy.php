<?php

namespace App\Policies;

use App\Models\Farm;
use App\Models\Pond;
use App\Models\User;

class PondPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Pond $pond): bool
    {
        return $this->ownsPond($user, $pond) || $this->isAssignedTechnician($user, $pond);
    }

    public function create(User $user, Farm $farm): bool
    {
        return $user->isAdmin() || ($user->isPeternak() && $farm->owner_id === $user->id);
    }

    public function update(User $user, Pond $pond): bool
    {
        return $this->ownsPond($user, $pond);
    }

    public function delete(User $user, Pond $pond): bool
    {
        return $this->ownsPond($user, $pond);
    }

    private function ownsPond(User $user, Pond $pond): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        if (! $user->isPeternak()) {
            return false;
        }

        return $this->ownerId($pond) === $user->id;
    }

    /**
     * Mengambil owner_id dari relasi yang sudah dimuat, atau query bila
     * relasi dimuat dengan kolom terbatas (partial select).
     */
    private function ownerId(Pond $pond): ?int
    {
        if ($pond->relationLoaded('farm')) {
            $ownerId = $pond->farm?->owner_id;

            if ($ownerId !== null) {
                return (int) $ownerId;
            }
        }

        $ownerId = $pond->farm()->value('owner_id');

        return $ownerId !== null ? (int) $ownerId : null;
    }

    private function isAssignedTechnician(User $user, Pond $pond): bool
    {
        if (! $user->isTeknisi()) {
            return false;
        }

        if ($pond->relationLoaded('devices')) {
            return $pond->devices->contains('technician_id', $user->id);
        }

        return $pond->devices()->where('technician_id', $user->id)->exists();
    }
}
