<?php

namespace App\Policies;

use App\Models\FeedingLog;
use App\Models\User;

class FeedingLogPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, FeedingLog $log): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        $pond = $log->relationLoaded('pond') ? $log->pond : $log->pond()->first();

        if ($pond === null) {
            return false;
        }

        if ($user->isPeternak()) {
            if ($pond->relationLoaded('farm')) {
                $ownerId = $pond->farm?->owner_id;

                if ($ownerId !== null) {
                    return (int) $ownerId === $user->id;
                }
            }

            return (int) $pond->farm()->value('owner_id') === $user->id;
        }

        return $user->isTeknisi()
            && $pond->devices()->where('technician_id', $user->id)->exists();
    }
}
