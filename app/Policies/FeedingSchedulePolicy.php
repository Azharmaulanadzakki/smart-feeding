<?php

namespace App\Policies;

use App\Models\FeedingSchedule;
use App\Models\Pond;
use App\Models\User;

class FeedingSchedulePolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, FeedingSchedule $schedule): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        $pond = $schedule->relationLoaded('pond') ? $schedule->pond : $schedule->pond()->first();

        return $pond !== null && $this->canAccessPond($user, $pond);
    }

    public function create(User $user, Pond $pond): bool
    {
        return $user->isAdmin() || ($user->isPeternak() && $this->ownsPond($user, $pond));
    }

    public function update(User $user, FeedingSchedule $schedule): bool
    {
        return $this->manages($user, $schedule);
    }

    public function delete(User $user, FeedingSchedule $schedule): bool
    {
        return $this->manages($user, $schedule);
    }

    public function undo(User $user, FeedingSchedule $schedule): bool
    {
        return $this->manages($user, $schedule);
    }

    private function manages(User $user, FeedingSchedule $schedule): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        $pond = $schedule->relationLoaded('pond') ? $schedule->pond : $schedule->pond()->first();

        return $pond !== null && $this->ownsPond($user, $pond);
    }

    private function ownsPond(User $user, Pond $pond): bool
    {
        if (! $user->isPeternak()) {
            return false;
        }

        if ($pond->relationLoaded('farm')) {
            $ownerId = $pond->farm?->owner_id;

            if ($ownerId !== null) {
                return (int) $ownerId === $user->id;
            }
        }

        return (int) $pond->farm()->value('owner_id') === $user->id;
    }

    private function canAccessPond(User $user, Pond $pond): bool
    {
        if ($this->ownsPond($user, $pond)) {
            return true;
        }

        return $user->isTeknisi()
            && $pond->devices()->where('technician_id', $user->id)->exists();
    }
}
