<?php

namespace App\Http\Requests;

use App\DataEncrypter;
use App\Models\User;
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
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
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
