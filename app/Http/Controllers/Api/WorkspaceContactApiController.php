<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class WorkspaceContactApiController extends Controller
{
    /**
     * GET /api/contacts
     *
     * Returns the workspace contacts a mobile client can direct support tickets to.
     * Primary contact is their assigned admin (admin_id). All other active superadmins
     * are listed as escalation contacts. The client picks one when opening a ticket;
     * the admin can later reassign via the web panel if needed.
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $adminId = $user->admin_id;

        // Their assigned admin comes first, labelled distinctly
        $primary = $adminId
            ? User::where('id', $adminId)
                ->where('status', 'active')
                ->first()
            : null;

        // All other active superadmins available for escalation
        $others = User::where('role', 'superadmin')
            ->where('status', 'active')
            ->when($primary, fn ($q) => $q->where('id', '!=', $primary->id))
            ->orderBy('name')
            ->get();

        $contacts = collect();

        if ($primary) {
            $contacts->push($this->formatContact($primary));
        }

        foreach ($others as $admin) {
            $contacts->push($this->formatContact($admin));
        }

        return response()->json(['data' => $contacts->values()]);
    }

    private function formatContact(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'avatar_url' => $user->avatar_url,
            'role_label' => $user->bio ?: 'Admin',
            'is_online' => $user->isOnline(),
            'last_seen' => $user->last_seen,
        ];
    }
}
