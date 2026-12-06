<?php

namespace App\Policies;

use App\Models\Family;
use App\Models\Person;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class PersonPolicy
{
    /**
     * Index responses are scoped to the user's allowed families.
     */
    public function viewAny(User $user): Response
    {
        return Response::allow();
    }

    public function view(User $user, Person $person): Response
    {
        return $user->canAccessFamily($person->family_id)
            ? Response::allow()
            : Response::denyAsNotFound();
    }

    public function create(User $user, Family $family): Response
    {
        return $user->canAccessFamily($family)
            ? Response::allow()
            : Response::denyAsNotFound();
    }

    public function update(User $user, Person $person): Response
    {
        return $user->canAccessFamily($person->family_id)
            ? Response::allow()
            : Response::denyAsNotFound();
    }

    public function delete(User $user, Person $person): Response
    {
        return $this->update($user, $person);
    }

    public function restore(User $user, Person $person): Response
    {
        return Response::deny();
    }

    public function forceDelete(User $user, Person $person): Response
    {
        return Response::deny();
    }
}
