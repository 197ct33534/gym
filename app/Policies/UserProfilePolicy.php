<?php

namespace App\Policies;

use App\Models\User;
use App\Models\UserProfile;

class UserProfilePolicy
{
    public function view(User $user, UserProfile $profile): bool
    {
        return $profile->user_id === $user->id;
    }

    public function update(User $user, UserProfile $profile): bool
    {
        return $this->view($user, $profile);
    }

    public function create(User $user): bool
    {
        return $user->hasVerifiedEmail();
    }
}
