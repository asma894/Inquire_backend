<?php

namespace App\Http\Controllers;

use App\Models\SecuritySetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SecuritySettingsController extends Controller
{
    private function guard(): void
    {
        abort_unless(auth()->user()?->isSuperAdmin(), 403);
    }

    public function index(): View
    {
        $this->guard();

        return view('pages.security.index', [
            'title' => 'Security Settings',
            'settings' => SecuritySetting::current(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $this->guard();

        $validated = $request->validate([
            'lockout_enabled' => ['nullable', 'boolean'],
            'max_attempts' => ['required', 'integer', 'min:1', 'max:20'],
            'window_minutes' => ['required', 'integer', 'min:1', 'max:1440'],
            'lockout_type' => ['required', 'in:permanent,temporary'],
            'lockout_duration_minutes' => ['required', 'integer', 'min:1', 'max:1440'],
            'warn_after_attempts' => ['required', 'integer', 'min:1', 'max:20'],
        ]);

        // Unchecked checkboxes are absent from the request.
        $validated['lockout_enabled'] = $request->boolean('lockout_enabled');

        // Warning threshold should never exceed the lockout threshold.
        $validated['warn_after_attempts'] = min(
            $validated['warn_after_attempts'],
            $validated['max_attempts']
        );

        SecuritySetting::current()->update($validated);

        return back()->with('success', 'Security settings updated successfully.');
    }
}
