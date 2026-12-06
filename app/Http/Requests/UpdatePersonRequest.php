<?php

namespace App\Http\Requests;

use App\Models\Person;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdatePersonRequest extends FormRequest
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
            'parent_id' => ['sometimes', 'nullable', 'integer', 'exists:persons,id'],
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'gender' => ['sometimes', 'required', Rule::in(['m', 'f'])],
            'status' => ['sometimes', 'boolean'],
            'born_date' => ['sometimes', 'nullable', 'date', 'before_or_equal:today'],
            'died_date' => ['sometimes', 'nullable', 'date', 'before_or_equal:today'],
            'spouse_name' => ['sometimes', 'nullable', 'string', 'max:255'],
            'notes' => ['sometimes', 'nullable', 'string'],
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

                /** @var Person $person */
                $person = $this->route('person');

                if ($this->has('parent_id')) {
                    $parentId = $this->integer('parent_id');

                    if ($parentId === $person->id) {
                        $validator->errors()->add('parent_id', 'A person cannot be their own parent.');
                    } else {
                        $parent = $parentId ? Person::find($parentId) : null;

                        if ($parentId && (! $parent || $parent->family_id !== $person->family_id)) {
                            $validator->errors()->add('parent_id', 'The selected parent must belong to the same family.');
                        } elseif ($parent && $this->wouldCreateCycle($parent, $person)) {
                            $validator->errors()->add('parent_id', 'The selected parent cannot be a descendant of this person.');
                        }
                    }
                }

                $bornDate = $this->has('born_date')
                    ? $this->input('born_date')
                    : $person->born_date?->toDateString();
                $diedDate = $this->has('died_date')
                    ? $this->input('died_date')
                    : $person->died_date?->toDateString();

                if ($bornDate && $diedDate && $diedDate < $bornDate) {
                    $validator->errors()->add('died_date', 'The died date must be after or equal to the born date.');
                }
            },
        ];
    }

    /**
     * Walk up from the proposed parent to detect a cycle in the tree.
     */
    private function wouldCreateCycle(Person $parent, Person $person): bool
    {
        $visited = [];
        $current = $parent;

        while ($current !== null) {
            if (in_array($current->id, $visited, true)) {
                return false;
            }

            if ($current->id === $person->id) {
                return true;
            }

            $visited[] = $current->id;
            $current = $current->parent_id ? Person::find($current->parent_id) : null;
        }

        return false;
    }
}
