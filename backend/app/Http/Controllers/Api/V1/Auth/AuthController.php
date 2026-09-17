<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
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

        $login = $validated['login'];
        $fieldType = filter_var($login, FILTER_VALIDATE_EMAIL) ? 'email' : 'username';

        $credentials = [
            $fieldType => $login,
            'password' => $validated['password'],
        ];

        $attempted = Auth::attempt($credentials, $request->boolean('remember'));

        // Fallback for demo accounts if user entered underscore instead of dot or vice versa
        if (!$attempted) {
            $candidates = [
                str_replace('_', '.', $login),
                str_replace('.', '_', $login),
                str_replace('_', '', $login),
            ];

            foreach ($candidates as $altLogin) {
                if ($altLogin !== $login) {
                    $altField = filter_var($altLogin, FILTER_VALIDATE_EMAIL) ? 'email' : 'username';
                    if (Auth::attempt([$altField => $altLogin, 'password' => $validated['password']], $request->boolean('remember'))) {
                        $attempted = true;
                        break;
                    }
                }
            }
        }

        if (!$attempted) {
            throw ValidationException::withMessages([
                'login' => [__('auth.failed')],
            ]);
        }

        $user = Auth::user();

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
