<?php

namespace App\Http\Requests;

use App\DataEncrypter;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreUserRequest extends FormRequest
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
            'role' => ['sometimes', 'string', 'in:editor,reader'],
            'family_id' => ['required', 'integer', 'exists:families,id'],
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

                $emailHash = app(DataEncrypter::class)->hash((string) $this->input('email'));

                if (User::where('email_hash', $emailHash)->exists()) {
                    $validator->errors()->add('email', 'The email has already been taken.');

                    return;
                }

                $familyId = $this->integer('family_id');

                if (! $this->user()?->canAccessFamily($familyId)) {
                    $validator->errors()->add('family_id', 'You are not allowed to assign admins to this family.');
                }
            },
        ];
    }
}
