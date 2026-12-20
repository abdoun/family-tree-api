<?php

namespace App\Http\Requests;

use App\DataEncrypter;
use App\Models\User;
use App\Services\CaptchaService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'captcha_id' => ['required', 'string'],
            'captcha_answer' => ['required', 'string'],
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $captcha = app(CaptchaService::class);

                if (! $captcha->verify($this->input('captcha_id'), $this->input('captcha_answer'))) {
                    $validator->errors()->add('captcha_answer', 'The security check is incorrect or has expired.');
                }
            },
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty() || ! $this->filled('email')) {
                    return;
                }

                $emailHash = app(DataEncrypter::class)->hash((string) $this->input('email'));

                if (User::where('email_hash', $emailHash)->exists()) {
                    $validator->errors()->add('email', 'The email has already been taken.');
                }
            },
        ];
    }
}
