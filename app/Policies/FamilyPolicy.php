<?php

namespace App\Policies;

use App\Models\Family;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class FamilyPolicy
{
    /**
     * Index responses are scoped to the user's allowed families.
     */
    public function viewAny(User $user): Response
    {
        return Response::allow();
    }

    public function view(User $user, Family $family): Response
    {
        return $user->canAccessFamily($family)
            ? Response::allow()
            : Response::denyAsNotFound();
    }

    public function create(User $user): Response
    {
        return $user->isSuper()
            ? Response::allow()
            : Response::deny('Only super admins can create families.');
    }

    public function update(User $user, Family $family): Response
    {
        if (! $user->canAccessFamily($family)) {
            return Response::denyAsNotFound();
        }

        return $user->isSuper() && $family->owner_id === $user->id
            ? Response::allow()
            : Response::deny('Only the owning super admin can modify this family.');
    }

    public function delete(User $user, Family $family): Response
    {
        return $this->update($user, $family);
    }

    public function restore(User $user, Family $family): Response
    {
        return Response::deny();
    }

    public function forceDelete(User $user, Family $family): Response
    {
        return Response::deny();
    }
}
