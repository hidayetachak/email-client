<?php

namespace App\Policies;

use App\Models\Email;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class EmailPolicy
{
    use HandlesAuthorization;

    public function view(User $user, Email $email)
    {
        return $user->id === $email->emailAccount->user_id;
    }

    public function update(User $user, Email $email)
    {
        return $user->id === $email->emailAccount->user_id;
    }

    public function delete(User $user, Email $email)
    {
        return $user->id === $email->emailAccount->user_id;
    }
}