<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    /**
     * Authenticate user via session cookie or API token
     */
    public function login(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'login' => ['required', 'string'],
            'password' => ['required', 'string'],
            'remember' => ['sometimes', 'boolean'],
        ]);

        $login = trim($validated['login']);
        $password = $validated['password'];

        // Step 1: Single cheap indexed query to find user (no bcrypt)
        $user = User::where('email', $login)
            ->orWhere('username', $login)
            ->first();

        // Fallback for demo accounts if user entered underscore instead of dot or vice versa
        if (! $user) {
            $candidates = array_unique(array_filter([
                str_replace('_', '.', $login),
                str_replace('.', '_', $login),
                str_replace('_', '', $login),
            ], fn($alt) => $alt !== $login));

            if (!empty($candidates)) {
                $user = User::where(function ($query) use ($candidates) {
                    foreach ($candidates as $alt) {
                        $query->orWhere('email', $alt)->orWhere('username', $alt);
                    }
                })->first();
            }
        }

        // Step 2: Exactly ONE bcrypt hash check (~70ms) instead of up to 4×
        if (! $user || ! Hash::check($password, $user->password)) {
            throw ValidationException::withMessages([
                'login' => [__('auth.failed')],
            ]);
        }

        Auth::login($user, $request->boolean('remember'));

        // Regenerate session if session middleware is active
        if ($request->hasSession()) {
            $request->session()->regenerate();
        }

        // Generate Sanctum Bearer Token for mobile/PWA and SSR fallback
        $token = $user->createToken('auth-token')->plainTextToken;

        // Load roles and assigned jurisdiction
        $user->loadMissing([
            'roles:id,name',
            'subCity:id,name_en,name_am',
            'woreda:id,name_en,name_am',
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Authenticated successfully.',
            'data' => [
                'user' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'username' => $user->username,
                    'sub_city_id' => $user->sub_city_id,
                    'woreda_id' => $user->woreda_id,
                    'sub_city' => $user->subCity,
                    'woreda' => $user->woreda,
                    'roles' => $user->roles->pluck('name'),
                ],
                'token' => $token,
            ],
        ]);
    }

    /**
     * Retrieve the currently authenticated user
     */
    public function user(Request $request): JsonResponse
    {
        $user = $request->user();

        $user->loadMissing([
            'roles:id,name',
            'subCity:id,name_en,name_am',
            'woreda:id,name_en,name_am',
        ]);

        return response()->json([
            'success' => true,
            'data' => [
                'user' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'username' => $user->username,
                    'sub_city_id' => $user->sub_city_id,
                    'woreda_id' => $user->woreda_id,
                    'sub_city' => $user->subCity,
                    'woreda' => $user->woreda,
                    'roles' => $user->roles->pluck('name'),
                ],
            ],
        ]);
    }

    /**
     * Log out the authenticated user, revoking tokens and session
     */
    public function logout(Request $request): JsonResponse
    {
        $user = $request->user();

        if ($user) {
            // Revoke current Sanctum access token if authenticated via Bearer token
            if (method_exists($user, 'currentAccessToken') && $user->currentAccessToken()) {
                $user->currentAccessToken()->delete();
            }
        }

        // Clear web guard session
        Auth::guard('web')->logout();

        if ($request->hasSession()) {
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        return response()->json([
            'success' => true,
            'message' => 'Logged out successfully.',
        ]);
    }
}
