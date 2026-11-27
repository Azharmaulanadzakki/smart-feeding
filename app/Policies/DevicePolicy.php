<?php

namespace App\Policies;

use App\Models\Device;
use App\Models\Pond;
use App\Models\User;

class DevicePolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Device $device): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        if ($user->isTeknisi()) {
            return $device->technician_id === $user->id;
        }

        return $this->ownsPond($user, $device->pond_id);
    }

    public function create(User $user, Pond $pond): bool
    {
        return $user->isAdmin() || ($user->isPeternak() && $this->ownsPond($user, $pond->id));
    }

    /**
     * Teknisi boleh memperbarui perangkat yang ditugaskan kepadanya
     * (mis. status perawatan), peternak hanya untuk perangkat di kolamnya.
     */
    public function update(User $user, Device $device): bool
    {
        return $this->view($user, $device);
    }

    public function delete(User $user, Device $device): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        return $user->isPeternak() && $this->ownsPond($user, $device->pond_id);
    }

    private function ownsPond(User $user, int $pondId): bool
    {
        if (! $user->isPeternak()) {
            return false;
        }

        return Pond::query()
            ->whereKey($pondId)
            ->whereHas('farm', fn ($query) => $query->where('owner_id', $user->id))
            ->exists();
    }
}
