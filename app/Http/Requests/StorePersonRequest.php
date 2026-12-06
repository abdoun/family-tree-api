<?php

namespace App\Http\Requests;

use App\Models\Person;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StorePersonRequest extends FormRequest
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
            'family_id' => ['required', 'integer', 'exists:families,id'],
            'parent_id' => ['nullable', 'integer', 'exists:persons,id'],
            'name' => ['required', 'string', 'max:255'],
            'gender' => ['required', Rule::in(['m', 'f'])],
            'status' => ['sometimes', 'boolean'],
            'born_date' => ['nullable', 'date', 'before_or_equal:today'],
            'died_date' => ['nullable', 'date', 'before_or_equal:today'],
            'spouse_name' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string'],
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

                $familyId = $this->integer('family_id');

                if ($this->filled('parent_id')) {
                    $parent = Person::find($this->integer('parent_id'));

                    if (! $parent || $parent->family_id !== $familyId) {
                        $validator->errors()->add('parent_id', 'The selected parent must belong to the same family.');
                    }
                }

                $bornDate = $this->input('born_date');
                $diedDate = $this->input('died_date');

                if ($bornDate && $diedDate && $diedDate < $bornDate) {
                    $validator->errors()->add('died_date', 'The died date must be after or equal to the born date.');
                }
            },
        ];
    }
}
