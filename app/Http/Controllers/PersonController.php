<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePersonRequest;
use App\Http\Requests\UpdatePersonRequest;
use App\Http\Resources\PersonResource;
use App\Models\Family;
use App\Models\Person;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class PersonController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Person::class);

        $request->validate(['family_id' => ['sometimes', 'nullable', 'integer']]);
        $allowedFamilyIds = $this->allowedFamilyIds($request->user());

        if ($request->filled('family_id') && ! in_array($request->integer('family_id'), $allowedFamilyIds, true)) {
            abort(403, 'You cannot access persons in this family.');
        }

        $persons = Person::query()
            ->whereIn('family_id', $allowedFamilyIds)
            ->when($request->filled('family_id'), fn ($query) => $query->where('family_id', $request->integer('family_id')))
            ->with('parent')
            ->orderByRaw('born_date is null')
            ->orderBy('born_date')
            ->orderBy('name')
            ->paginate();

        return PersonResource::collection($persons);
    }

    public function store(StorePersonRequest $request): JsonResponse
    {
        /** @var Family $family */
        $family = Family::findOrFail($request->integer('family_id'));
        $this->authorize('create', [Person::class, $family]);

        /** @var Person $person */
        $person = $family->persons()->create([
            ...$request->validated(),
            'created_by' => $request->user()->id,
        ]);

        return (new PersonResource($person))->response()->setStatusCode(201);
    }

    public function show(Request $request, Person $person): PersonResource
    {
        $this->authorize('view', $person);

        return new PersonResource($person->load(['parent', 'children']));
    }

    public function update(UpdatePersonRequest $request, Person $person): PersonResource
    {
        $this->authorize('update', $person);

        $person->update($request->validated());

        return new PersonResource($person);
    }

    public function destroy(Person $person): JsonResponse
    {
        $this->authorize('delete', $person);

        $person->delete();

        return response()->json(['message' => 'Person deleted successfully.']);
    }
}
