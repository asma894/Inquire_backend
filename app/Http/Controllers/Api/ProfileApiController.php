<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class ProfileApiController extends Controller
{
    /** PATCH /api/profile */
    public function update(Request $request)
    {
        $user = $request->user();
        $validated = $request->validate([
            'name' => ['sometimes', 'string', 'max:100'],
            'phone' => ['sometimes', 'nullable', 'string', 'max:30'],
            'bio' => ['sometimes', 'nullable', 'string', 'max:500'],
        ]);
        $user->update($validated);

        return response()->json([
            'message' => 'Profile updated.',
            'user' => $this->fmt($user, $request),
        ]);
    }

    /** POST /api/profile/change-password */
    public function changePassword(Request $request)
    {
        $user = $request->user();
        $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);
        if (! Hash::check($request->current_password, $user->password)) {
            throw ValidationException::withMessages([
                'current_password' => ['Current password is incorrect.'],
            ]);
        }
        $user->update(['password' => Hash::make($request->password)]);
        $user->tokens()->delete();

        return response()->json(['message' => 'Password changed.']);
    }

    /** PATCH /api/profile/2fa */
    public function toggle2fa(Request $request)
    {
        $request->validate([
            'enabled' => ['required', 'boolean'],
        ]);

        $user = $request->user();
        $user->update(['two_factor_enabled' => $request->boolean('enabled')]);

        return response()->json([
            'message' => $user->two_factor_enabled
                ? 'Two-factor authentication enabled.'
                : 'Two-factor authentication disabled.',
            'two_factor_enabled' => (bool) $user->two_factor_enabled,
            'user' => $this->fmt($user, $request),
        ]);
    }

    /** POST /api/profile/avatar */
    public function uploadAvatar(Request $request)
    {
        $request->validate([
            'avatar' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]);

        $user = $request->user();

        if ($user->avatar && Storage::disk('public')->exists($user->avatar)) {
            Storage::disk('public')->delete($user->avatar);
        }

        $path = $request->file('avatar')->store('avatars', 'public');
        $user->update(['avatar' => $path]);

        $host = $request->getSchemeAndHttpHost();
        $avatarUrl = $host.'/storage/'.$path;

        return response()->json([
            'message' => 'Avatar updated.',
            'avatar_url' => $avatarUrl,
            'user' => $this->fmt($user, $request),
        ]);
    }

    private function fmt(User $user, Request $request): array
    {
        $host = $request->getSchemeAndHttpHost();
        $avatarUrl = $user->avatar ? $host.'/storage/'.$user->avatar : null;

        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role,
            'status' => $user->status,
            'phone' => $user->phone,
            'bio' => $user->bio,
            'avatar_url' => $avatarUrl,
            'two_factor_enabled' => (bool) $user->two_factor_enabled,
        ];
    }
}
