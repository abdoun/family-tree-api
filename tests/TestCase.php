<?php

namespace Tests;

use App\Models\User;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Auth;

abstract class TestCase extends BaseTestCase
{
    /**
     * Authenticate test requests with a real JWT.
     */
    protected function authenticate(User $user): void
    {
        $this->withToken(Auth::guard('api')->login($user));

        // Force the next request to load a fresh model from the database.
        Auth::forgetGuards();
    }
}
