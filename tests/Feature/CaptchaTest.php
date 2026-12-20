<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\CaptchaService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CaptchaTest extends TestCase
{
    use RefreshDatabase;

    public function test_captcha_endpoint_returns_an_id_and_an_svg_image(): void
    {
        $response = $this->getJson('/api/v1/captcha');

        $response->assertOk()
            ->assertJsonStructure(['id', 'image'])
            ->assertJsonPath('image', fn (string $image): bool => str_starts_with($image, 'data:image/svg+xml;base64,'));
    }

    public function test_login_requires_a_captcha(): void
    {
        User::factory()->create(['email' => 'nologin@example.com']);

        $this->postJson('/api/v1/login', [
            'email' => 'nologin@example.com',
            'password' => 'password',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('captcha_id');
    }

    public function test_login_rejects_a_wrong_captcha_answer(): void
    {
        User::factory()->create(['email' => 'wrongcaptcha@example.com']);
        $captcha = $this->solveCaptcha();

        $this->postJson('/api/v1/login', [
            'email' => 'wrongcaptcha@example.com',
            'password' => 'password',
            'captcha_id' => $captcha['captcha_id'],
            'captcha_answer' => 'WRONG',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('captcha_answer');
    }

    public function test_register_requires_a_captcha(): void
    {
        $this->postJson('/api/v1/register', [
            'name' => 'No Captcha',
            'email' => 'nocaptcha@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('captcha_id');
    }

    public function test_a_captcha_cannot_be_reused(): void
    {
        User::factory()->create(['email' => 'reuse@example.com']);
        $captcha = $this->solveCaptcha();

        $payload = [
            'email' => 'reuse@example.com',
            'password' => 'password',
            'captcha_id' => $captcha['captcha_id'],
            'captcha_answer' => $captcha['captcha_answer'],
        ];

        $this->postJson('/api/v1/login', $payload)->assertOk();

        $this->postJson('/api/v1/login', $payload)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('captcha_answer');
    }

    public function test_a_captcha_is_discarded_after_too_many_wrong_answers(): void
    {
        $captcha = app(CaptchaService::class)->generate();

        for ($i = 0; $i < 5; $i++) {
            $this->assertFalse(app(CaptchaService::class)->verify($captcha['id'], 'WRONG'));
        }

        $this->assertFalse(app(CaptchaService::class)->verify($captcha['id'], $captcha['code']));
    }
}
