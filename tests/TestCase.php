<?php

namespace Tests;

use App\Models\User;
use App\Services\CaptchaService;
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

    /**
     * Issue a fresh captcha challenge and return the id/answer fields.
     *
     * @return array{captcha_id: string, captcha_answer: string}
     */
    protected function solveCaptcha(): array
    {
        $challenge = app(CaptchaService::class)->generate();

        return [
            'captcha_id' => $challenge['id'],
            'captcha_answer' => $challenge['code'],
        ];
    }
}
