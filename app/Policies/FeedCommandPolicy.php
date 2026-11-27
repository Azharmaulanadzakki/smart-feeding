<?php

namespace App\Policies;

use App\Models\FeedCommand;
use App\Models\Pond;
use App\Models\User;

class FeedCommandPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function create(User $user, Pond $pond): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        if ($user->isPeternak()) {
            $ownerId = $pond->relationLoaded('farm')
                ? $pond->farm?->owner_id
                : $pond->farm()->value('owner_id');

            return $ownerId === $user->id;
        }

        return $user->isTeknisi()
            && $pond->devices()->where('technician_id', $user->id)->exists();
    }

    public function process(User $user, FeedCommand $command): bool
    {
        $pond = $command->relationLoaded('pond') ? $command->pond : $command->pond()->first();

        return $pond !== null && $this->create($user, $pond);
    }
}
