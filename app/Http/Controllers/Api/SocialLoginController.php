<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class SocialLoginController extends Controller
{
    public function __invoke(Request $request)
    {
        $request->validate([
            'id_token' => ['required', 'string'],
            'provider' => ['required', 'in:google,twitter'],
            'name' => ['required', 'string'],
            'email' => ['required', 'email'],
        ]);

        // Verify Firebase ID token
        $apiKey = config('services.firebase.web_api_key');

        $response = Http::post(
            "https://identitytoolkit.googleapis.com/v1/accounts:lookup?key={$apiKey}",
            ['idToken' => $request->id_token]
        );

        if ($response->failed() || empty($response->json('users'))) {
            return response()->json(['message' => 'Invalid or expired token.'], 401);
        }

        $firebaseUser = $response->json('users.0');
        $firebaseEmail = strtolower($firebaseUser['email'] ?? '');
        $requestEmail = strtolower($request->email);

        if ($firebaseEmail !== $requestEmail) {
            return response()->json(['message' => 'Token email mismatch.'], 401);
        }

        // Find or create user — store signup_method from provider
        $user = User::firstOrCreate(
            ['email' => $request->email],
            [
                'name' => $request->name,
                'password' => bcrypt(Str::random(32)),
                'role' => 'user',
                'status' => 'active',
                'signup_method' => $request->provider, // 'google' or 'twitter'
                'last_active_at' => now(),
            ]
        );

        // Update last active on every social login
        $user->update(['last_active_at' => now()]);

        // Ensure role assigned
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();
        $role = \Spatie\Permission\Models\Role::firstOrCreate(
            ['name' => 'user', 'guard_name' => 'web']
        );
        if (! $user->hasRole('user')) {
            $user->assignRole($role);
        }

        if ($user->status !== 'active') {
            return response()->json(['message' => 'Account deactivated.'], 403);
        }

        $user->tokens()->delete();
        $token = $user->createToken('mobile-app')->plainTextToken;

        return response()->json([
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role,
                'status' => $user->status,
                'phone' => $user->phone,
                'bio' => $user->bio,
                'signup_method' => $user->signup_method,
                'is_online' => true,
                'last_seen' => 'Online',
            ],
            'access_token' => $token,
            'token_type' => 'Bearer',
        ]);
    }
}
