<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Auth\Access\Response;

class UserPolicy
{
    public function viewAny(User $user): Response
    {
        return $user->isSuper()
            ? Response::allow()
            : Response::deny('Only super admins can manage admins.');
    }

    public function view(User $user, User $target): Response
    {
        if (! $user->isSuper()) {
            return Response::deny('Only super admins can manage admins.');
        }

        if ($target->id === $user->id || $user->canAccessFamily($target->family_id)) {
            return Response::allow();
        }

        return Response::denyAsNotFound();
    }

    public function create(User $user): Response
    {
        return $user->isSuper()
            ? Response::allow()
            : Response::deny('Only super admins can manage admins.');
    }

    public function update(User $user, User $target): Response
    {
        return $this->view($user, $target);
    }

    public function delete(User $user, User $target): Response
    {
        if (! $user->isSuper()) {
            return Response::deny('Only super admins can manage admins.');
        }

        if ($target->id === $user->id) {
            return Response::deny('You cannot delete your own account.');
        }

        // Deleting a super admin would cascade-delete every family they own.
        if ($target->isSuper()) {
            return Response::deny('Super admins cannot be deleted.');
        }

        return $user->canAccessFamily($target->family_id)
            ? Response::allow()
            : Response::denyAsNotFound();
    }

    public function restore(User $user, User $target): Response
    {
        return Response::deny();
    }

    public function forceDelete(User $user, User $target): Response
    {
        return Response::deny();
    }
}
