<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    /**
     * Validate local account credentials and establish a session.
     *
     * Local-only login: accounts are created by the seeder (see
     * database/seeders/LocalUserSeeder.php). There is no public registration.
     */
    public function login(Request $request): JsonResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'string', 'email', 'max:254'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::attempt($credentials, false)) {
            throw ValidationException::withMessages([
                'email' => __('The provided credentials are incorrect.'),
            ]);
        }

        // Regenerate the session id on privilege change (login).
        $request->session()->regenerate();

        return ApiResponse::data([
            'authenticated' => true,
            'user' => $request->user()->toSafeArray(),
        ]);
    }

    /**
     * The current user's safe profile.
     */
    public function me(Request $request): JsonResponse
    {
        return ApiResponse::data($request->user()->toSafeArray());
    }

    /**
     * Invalidate the local session.
     */
    public function logout(Request $request): JsonResponse
    {
        // The routes are guarded by `auth:sanctum`, and the Authenticate middleware
        // calls shouldUse('sanctum') on success — making the stateless Sanctum
        // RequestGuard the default for the rest of the request. A bare Auth::logout()
        // would hit that stateless guard (which has no logout()). Instead, log out the
        // session-based guard that login() used, then wipe the session so no guard can
        // resolve the user on subsequent requests.
        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return ApiResponse::data(['authenticated' => false]);
    }
}
