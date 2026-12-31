<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreFamilyRequest;
use App\Http\Requests\UpdateFamilyRequest;
use App\Http\Resources\FamilyResource;
use App\Http\Resources\PersonResource;
use App\Models\Family;
use App\Models\Person;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Collection;

class FamilyController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Family::class);

        $families = Family::query()
            ->whereIn('id', $this->allowedFamilyIds($request->user()))
            ->with('owner')
            ->withCount('persons')
            ->latest()
            ->orderByDesc('id')
            ->paginate();

        return FamilyResource::collection($families);
    }

    public function store(StoreFamilyRequest $request): JsonResponse
    {
        $this->authorize('create', Family::class);

        /** @var Family $family */
        $family = $request->user()->ownedFamilies()->create($request->validated());

        return (new FamilyResource($family->load('owner')))->response()->setStatusCode(201);
    }

    public function show(Request $request, Family $family): FamilyResource
    {
        $this->authorize('view', $family);

        return new FamilyResource($family->load('owner')->loadCount('persons'));
    }

    public function update(UpdateFamilyRequest $request, Family $family): FamilyResource
    {
        $this->authorize('update', $family);

        $family->update($request->validated());

        return new FamilyResource($family);
    }

    public function destroy(Family $family): JsonResponse
    {
        $this->authorize('delete', $family);

        $family->delete();

        return response()->json(['message' => 'Family deleted successfully.']);
    }

    /**
     * Return the family tree as nested persons (roots with their descendants).
     */
    public function tree(Family $family): AnonymousResourceCollection
    {
        $this->authorize('view', $family);

        return PersonResource::collection($this->buildTree($family));
    }

    public function publicIndex(): AnonymousResourceCollection
    {
        $families = Family::query()
            ->where('is_public', true)
            ->with('owner')
            ->withCount('persons')
            ->latest()
            ->orderByDesc('id')
            ->paginate();

        return FamilyResource::collection($families);
    }

    public function publicShow(Family $family): FamilyResource
    {
        abort_unless($family->is_public, 404);

        return new FamilyResource($family->load('owner')->loadCount('persons'));
    }

    public function publicTree(Family $family): AnonymousResourceCollection
    {
        abort_unless($family->is_public, 404);

        return PersonResource::collection($this->buildTree($family));
    }

    private function buildTree(Family $family): Collection
    {
        $persons = $family->persons()
            ->orderByRaw('born_date is null')
            ->orderBy('born_date')
            ->orderBy('name')
            ->get();
        $personsByParent = $persons->groupBy(fn (Person $person): int => (int) ($person->parent_id ?? 0));

        $buildBranch = function (int $parentId) use (&$buildBranch, $personsByParent): Collection {
            return $personsByParent
                ->get($parentId, collect())
                ->map(function (Person $person) use ($buildBranch): Person {
                    $person->setRelation('children', $buildBranch((int) $person->id));

                    return $person;
                })
                ->values();
        };

        return $buildBranch(0);
    }
}
