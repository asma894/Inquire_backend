<?php

namespace App\Http\Controllers;

use App\Models\AiConfig;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AiConfigController extends Controller
{
    // ── Guard helper ──────────────────────────────────────────────────────────
    private function guard(string $permission = 'ai.config.manage'): void
    {
        $user = auth()->user();
        abort_unless($user->isSuperAdmin() || $user->hasPermissionTo($permission), 403);
    }

    // ── Index ─────────────────────────────────────────────────────────────────
    public function index(): View
    {
        $this->guard();

        $config = AiConfig::forUser(auth()->id());

        return view('pages.ai.ai_config', [
            'title' => 'AI Configuration',
            'config' => $config,
            'providers' => $config->providersForView(),
        ]);
    }

    // ── Update general settings (temperature, max_tokens, system_prompt) ──────
    public function update(Request $request): RedirectResponse
    {
        $this->guard();

        $validated = $request->validate([
            'temperature' => ['required', 'numeric', 'min:0', 'max:2'],
            'max_tokens' => ['required', 'integer', 'min:100', 'max:32000'],
            'system_prompt' => ['nullable', 'string', 'max:5000'],
        ]);

        AiConfig::forUser(auth()->id())->update($validated);

        return back()->with('success', 'AI configuration updated successfully.');
    }

    // ── Activate a provider (make it the one active chatbot model) ────────────
    public function activateProvider(Request $request, string $slug): JsonResponse
    {
        $this->guard();

        try {
            AiConfig::forUser(auth()->id())->setActiveProvider($slug);

            return response()->json(['success' => true, 'active' => $slug]);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    // ── Update a provider's API key / model / enabled flag ───────────────────
    public function updateProvider(Request $request, string $slug): JsonResponse
    {
        $this->guard();

        $validated = $request->validate([
            'api_key' => ['nullable', 'string', 'max:200'],
            'model' => ['nullable', 'string', 'max:100'],
            'enabled' => ['sometimes', 'boolean'],
        ]);

        // ✅ Removed: Grok cannot be disabled restriction

        try {
            AiConfig::forUser(auth()->id())->updateProvider($slug, $validated);

            return response()->json(['success' => true]);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    // ── Toggle active provider on/off (enable + set active in one step) ───────
    public function toggle(Request $request): JsonResponse
    {
        $this->guard();

        $request->validate([
            'provider' => ['required', 'string', 'in:'.implode(',', AiConfig::PROVIDERS)],
        ]);

        $slug = $request->input('provider');
        $config = AiConfig::forUser(auth()->id());

        try {
            $isEnabled = $slug === 'grok'
                ? true // Grok is always considered enabled if it has a key
                : (bool) ($config->{"{$slug}_enabled"} ?? false);

            if ($isEnabled && $slug !== 'grok') {
                $config->updateProvider($slug, ['enabled' => false]);
                $newActive = $config->fresh()->active_provider;

                return response()->json(['success' => true, 'active' => $newActive, 'enabled' => false]);
            } else {
                $config->updateProvider($slug, ['enabled' => true]);

                return response()->json(['success' => true, 'enabled' => true]);
            }
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    // ── Stats endpoint (for dashboard widgets) ────────────────────────────────
    public function stats(): JsonResponse
    {
        $this->guard();

        $config = AiConfig::forUser(auth()->id());

        return response()->json([
            'active_provider' => $config->active_provider,
            'active_model' => $config->getActiveModel(),
            'providers' => collect($config->providersForView())->map(fn ($p) => [
                'slug' => $p['slug'],
                'label' => $p['label'],
                'enabled' => $p['enabled'],
                'active' => $p['active'],
                'ready' => $p['ready'],
            ]),
        ]);
    }

    // ── Stub methods required by routes ───────────────────────────────────────
    // (implement these when you add conversation tracking)

    public function resetCounters(): JsonResponse
    {
        $this->guard();

        return response()->json(['success' => true, 'message' => 'Counters reset.']);
    }

    public function clearError(): JsonResponse
    {
        $this->guard();

        return response()->json(['success' => true]);
    }

    public function deleteConversation(Request $request, $conversation): JsonResponse
    {
        $this->guard();

        return response()->json(['success' => true]);
    }

    public function setFallback(Request $request): JsonResponse
    {
        $this->guard();

        $request->validate([
            'provider' => ['nullable', 'string', 'in:'.implode(',', AiConfig::PROVIDERS)],
        ]);

        $slug = $request->input('provider');
        $config = AiConfig::forUser(auth()->id());

        if ($slug && $slug === $config->active_provider) {
            return response()->json([
                'success' => false,
                'message' => 'Fallback cannot be the same as the active provider.',
            ], 422);
        }

        $config->update(['fallback_provider' => $slug]);

        return response()->json(['success' => true, 'fallback' => $slug]);
    }
}
