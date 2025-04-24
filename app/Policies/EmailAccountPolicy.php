<?php

namespace App\Policies;



use App\Models\EmailAccount;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class EmailAccountPolicy
{
    use HandlesAuthorization;

    public function view(User $user, EmailAccount $emailAccount)
    {
        return $user->id === $emailAccount->user_id;
    }

    public function update(User $user, EmailAccount $emailAccount)
    {
        return $user->id === $emailAccount->user_id;
    }

    public function delete(User $user, EmailAccount $emailAccount)
    {
        return $user->id === $emailAccount->user_id;
    }
}
