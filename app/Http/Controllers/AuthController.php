<?php

namespace App\Http\Controllers;

use App\DataEncrypter;
use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function register(RegisterRequest $request): JsonResponse
    {
        $data = $request->validated();

        // Self-signup creates an owner account (super). The owner can then create
        // editor/reader accounts that belong to their families.
        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => $data['password'],
            'role' => 'super',
        ]);

        return (new UserResource($user))->response()->setStatusCode(201);
    }

    public function login(LoginRequest $request): JsonResponse
    {
        $credentials = $request->validated();

        /** @var User|null $user */
        $user = User::where('email_hash', app(DataEncrypter::class)->hash($credentials['email']))->first();

        if (! $user || ! $user->is_active || ! Hash::check($credentials['password'], $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['The provided credentials are incorrect.'],
            ]);
        }

        $user->forceFill(['last_login_at' => now()])->saveQuietly();

        $token = Auth::guard('api')->fromUser($user);

        return response()->json([
            'token' => $token,
            'token_type' => 'Bearer',
            'expires_in' => config('jwt.ttl') * 60,
            'user' => new UserResource($user),
        ]);
    }

    public function me(Request $request): UserResource
    {
        /** @var User $user */
        $user = $request->user();

        return new UserResource($user);
    }

    public function logout(): JsonResponse
    {
        // JWTs are stateless: the client simply discards the token.
        return response()->json(['message' => 'Logged out successfully.']);
    }

    /**
     * Delete the authenticated user's own account.
     *
     * Only super (owner) users may delete their own account. Editors/readers
     * must be removed by their super admin. Super admins must delete the
     * families they own first, since deleting them would cascade to every
     * person in those families.
     */
    public function destroy(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        if (! $user->isSuper()) {
            abort(403, 'Only super admins can delete accounts.');
        }

        $request->validate([
            'password' => ['required', 'current_password:api'],
        ]);

        if ($user->ownedFamilies()->exists()) {
            throw ValidationException::withMessages([
                'account' => ['Delete the families you own before deleting your account.'],
            ]);
        }

        $user->delete();

        return response()->json(['message' => 'Account deleted successfully.']);
    }
}
