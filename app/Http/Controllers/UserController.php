<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreUserRequest;
use App\Http\Requests\UpdateUserRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class UserController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', User::class);
        $allowedFamilyIds = $this->allowedFamilyIds($request->user());

        $users = User::query()
            ->where(function ($query) use ($allowedFamilyIds, $request): void {
                $query->whereIn('family_id', $allowedFamilyIds)
                    ->orWhere('id', $request->user()->id);
            })
            ->with('family')
            ->latest()
            ->orderByDesc('id')
            ->paginate();

        return UserResource::collection($users);
    }

    public function store(StoreUserRequest $request): JsonResponse
    {
        $this->authorize('create', User::class);

        $data = $request->validated();

        /** @var User $user */
        $user = User::create([
            ...$data,
            'role' => $data['role'] ?? 'editor',
        ]);

        return (new UserResource($user->load('family')))->response()->setStatusCode(201);
    }

    public function show(User $user): UserResource
    {
        $this->authorize('view', $user);

        return new UserResource($user->load('family'));
    }

    public function update(UpdateUserRequest $request, User $user): UserResource
    {
        $this->authorize('update', $user);

        $user->update($request->validated());

        return new UserResource($user);
    }

    public function destroy(User $user): JsonResponse
    {
        $this->authorize('delete', $user);

        $user->delete();

        return response()->json(['message' => 'Admin deleted successfully.']);
    }
}
