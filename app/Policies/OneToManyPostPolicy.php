<?php

namespace App\Policies;

use App\Models\OneToManyPost;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class OneToManyPostPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, OneToManyPost $record): Response
    {
        return $this->manage($user, $record)
            ? Response::allow()
            : Response::denyAsNotFound();
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, OneToManyPost $record): Response
    {
        return $this->manage($user, $record)
            ? Response::allow()
            : Response::denyAsNotFound();
    }

    public function delete(User $user, OneToManyPost $record): Response
    {
        return $this->manage($user, $record)
            ? Response::allow()
            : Response::denyAsNotFound();
    }

    private function manage(User $user, OneToManyPost $record): bool
    {
        return $user->isAdmin() || $user->id === $record->user_id;
    }
}
