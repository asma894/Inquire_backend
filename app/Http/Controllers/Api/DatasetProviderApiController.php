<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\DatasetProvider;
use App\Models\User;
use Illuminate\Http\JsonResponse;

/**
 * Used exclusively by the mobile app.
 * Returns only enabled providers belonging to the authenticated user's admin workspace.
 */
class DatasetProviderApiController extends Controller
{
    /**
     * GET /api/providers
     * Returns the list of currently enabled providers for this user's admin workspace.
     */
    public function index(): JsonResponse
    {
        $adminId = $this->resolveAdminId();

        if (! $adminId) {
            return response()->json([
                'success' => true,
                'data' => [],
                'providers' => [],
                'count' => 0,
                'hash' => '',
            ]);
        }

        $providers = DatasetProvider::enabled()
            ->forAdmin($adminId)
            ->ordered()
            ->get()
            ->map(fn (DatasetProvider $p) => $this->formatProvider($p));

        return response()->json([
            'success' => true,
            'data' => $providers,
            'providers' => $providers,
            'count' => $providers->count(),
            'hash' => md5($providers->toJson()),
        ]);
    }

    /**
     * GET /api/providers/{slug}
     * Returns a single enabled provider by slug within the user's admin workspace.
     */
    public function show(string $slug): JsonResponse
    {
        $adminId = $this->resolveAdminId();

        $provider = DatasetProvider::where('slug', $slug)
            ->where('is_enabled', true)
            ->when($adminId, fn ($q) => $q->where('created_by', $adminId))
            ->firstOrFail();

        return response()->json([
            'success' => true,
            'provider' => $this->formatProvider($provider),
        ]);
    }

    private function formatProvider(DatasetProvider $provider): array
    {
        $inputModes = DatasetProvider::mobileInputModes($provider->type);

        return [
            'id' => $provider->id,
            'name' => $provider->name,
            'slug' => $provider->slug,
            'type' => $provider->type,
            'setup_mode' => $provider->setupMode(),
            'connect_endpoint' => $provider->mobileConnectEndpoint(),
            'input_modes' => $inputModes,
            'form_fields' => $inputModes ? null : DatasetProvider::mobileSetupFields($provider->type),
            // Legacy key — always null; credentials are entered by the mobile user at dataset creation.
            'config' => null,
        ];
    }

    // ── Helpers ───────────────────────────────────────────────────────────────

    /**
     * Resolve which admin's providers to return.
     * - If the mobile user has admin_id set, use that admin.
     * - Otherwise fall back to the first superadmin in the system.
     */
    private function resolveAdminId(): ?int
    {
        $user = auth()->user();

        if ($user && $user->admin_id) {
            return $user->admin_id;
        }

        return User::where('role', 'superadmin')->value('id');
    }
}
