<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;

abstract class Controller
{
    use AuthorizesRequests;

    /**
     * The families the given user is allowed to access.
     *
     * A super admin owns families; an editor/reader belongs to exactly one family.
     *
     * @return array<int, int>
     */
    protected function allowedFamilyIds(User $user): array
    {
        return $user->allowedFamilyIds();
    }
}
