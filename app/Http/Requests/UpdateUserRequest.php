<?php

namespace App\Http\Requests;

use App\DataEncrypter;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class UpdateUserRequest extends FormRequest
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
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'email' => ['sometimes', 'required', 'email', 'max:255'],
            'password' => ['sometimes', 'required', 'string', 'min:8', 'confirmed'],
            'role' => ['sometimes', 'string', 'in:editor,reader'],
            'family_id' => ['sometimes', 'nullable', 'integer', 'exists:families,id'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                /** @var User $target */
                $target = $this->route('user');

                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                if ($this->filled('email')) {
                    $emailHash = app(DataEncrypter::class)->hash((string) $this->input('email'));

                    if (User::where('email_hash', $emailHash)->whereKeyNot($target->id)->exists()) {
                        $validator->errors()->add('email', 'The email has already been taken.');
                    }
                }

                if ($validator->errors()->isNotEmpty() || ! $this->filled('family_id')) {
                    return;
                }

                if (! $this->user()?->canAccessFamily($this->integer('family_id'))) {
                    $validator->errors()->add('family_id', 'You are not allowed to assign admins to this family.');
                }
            },
        ];
    }
}
