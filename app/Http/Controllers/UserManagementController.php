<?php

namespace App\Http\Controllers;

use App\Mail\AdminCredentialsMail;
use App\Models\AdminNotification;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Spatie\Permission\Models\Role;

class UserManagementController extends Controller
{
    private function can(string $permission): bool
    {
        $user = auth()->user();

        return $user->isSuperAdmin() || $user->hasPermissionTo($permission);
    }

    /**
     * Letters + numbers only — survives email clients that strip symbols,
     * and is clearly distinct from 6-digit OTP codes.
     */
    private function generateSecurePassword(): string
    {
        do {
            $password = Str::password(16, letters: true, numbers: true, symbols: false);
        } while (! preg_match('/[a-z]/i', $password) || ! preg_match('/\d/', $password));

        return $password;
    }

    /** Set password, verify hash, then email credentials. */
    private function issueCredentials(User $user): void
    {
        $plainPassword = $this->generateSecurePassword();
        $user->update(['password' => $plainPassword]);

        if (! Hash::check($plainPassword, $user->fresh()->password)) {
            throw new \RuntimeException('Password could not be stored for '.$user->email);
        }

        Mail::to($user->email)->send(new AdminCredentialsMail($user->fresh(), $plainPassword));
    }

    public function index(): View
    {
        abort_unless($this->can('consult_user_list'), 403);

        $adminUsers = User::where('role', '!=', 'superadmin')
            ->where('signup_method', 'admin')
            ->with('roles')
            ->latest()
            ->get();

        $mobileUsers = User::where('role', '!=', 'superadmin')
            ->whereIn('signup_method', ['email', 'google', 'twitter'])
            ->with('roles')
            ->latest()
            ->get();

        return view('pages.users.index', [
            'title' => 'User Management',
            'adminUsers' => $adminUsers,
            'mobileUsers' => $mobileUsers,
            'isSuperAdmin' => auth()->user()->isSuperAdmin(),
        ]);
    }

    public function create(): View
    {
        abort_unless(auth()->user()->isSuperAdmin(), 403);

        $roles = Role::where('name', '!=', 'superadmin')->with('permissions')->get();

        return view('pages.users.create', [
            'title' => 'Add User',
            'roles' => $roles,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless(auth()->user()->isSuperAdmin(), 403);

        $validated = $request->validate([
            'fname' => ['required', 'string', 'max:100'],
            'lname' => ['required', 'string', 'max:100'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:30'],
            'bio' => ['nullable', 'string', 'max:255'],
            'role' => ['required', 'string', 'exists:roles,name'],
        ]);

        $user = User::create([
            'name' => trim($validated['fname'].' '.$validated['lname']),
            'email' => $validated['email'],
            'password' => Str::password(32),
            'phone' => $validated['phone'] ?? null,
            'bio' => $validated['bio'] ?? null,
            'role' => $validated['role'],
            'status' => 'active',
            'signup_method' => 'admin',
            'email_verified_at' => now(),
        ]);

        $user->assignRole($validated['role']);

        $this->issueCredentials($user);

        AuditLog::record('user.created', $user, ['role' => $validated['role']]);

        return redirect()->route('users.index')
            ->with('success', "User \"{$user->name}\" created. Login credentials sent to {$user->email}.");
    }

    public function edit(User $user): View
    {
        abort_unless($this->can('edit_user'), 403);

        $roles = Role::where('name', '!=', 'superadmin')->with('permissions')->get();

        return view('pages.users.edit', [
            'title' => 'Edit User',
            'editUser' => $user,
            'roles' => $roles,
        ]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        abort_unless($this->can('edit_user'), 403);

        $validated = $request->validate([
            'role' => ['required', 'string', 'exists:roles,name'],
        ]);

        $before = $user->only(['role']);

        $user->update(['role' => $validated['role']]);
        $user->syncRoles([$validated['role']]);

        $after = $user->fresh()->only(['role']);
        if ($before['role'] !== $after['role']) {
            AuditLog::record('user.updated', $user, [
                'role' => ['from' => $before['role'], 'to' => $after['role']],
            ]);
        }

        return redirect()->route('users.index')->with('success', 'User role updated successfully.');
    }

    public function toggleStatus(User $user): RedirectResponse
    {
        $permission = $user->status === 'active' ? 'deactivate_user' : 'activate_user';
        abort_unless($this->can($permission), 403);

        $newStatus = $user->status === 'active' ? 'inactive' : 'active';
        $user->update(['status' => $newStatus]);

        if ($newStatus === 'inactive') {
            DB::table('sessions')->where('user_id', $user->id)->delete();
            $user->tokens()->delete();
        }

        AdminNotification::create([
            'triggered_by' => auth()->id(),
            'type' => 'account_'.$newStatus,
            'message' => "{$user->name}'s account was {$newStatus}d by ".auth()->user()->name.'.',
        ]);

        AuditLog::record('user.'.$newStatus, $user, ['status' => $newStatus]);

        return redirect()->route('users.index')->with('success', "User {$newStatus}d successfully.");
    }

    public function destroy(User $user): RedirectResponse
    {
        abort_unless($this->can('delete_user'), 403);

        DB::table('sessions')->where('user_id', $user->id)->delete();
        $user->tokens()->delete();

        AuditLog::record('user.deleted', $user);
        $name = $user->name;
        $user->delete();

        return redirect()->route('users.index')->with('success', "User \"{$name}\" deleted.");
    }

    public function resendCredentials(User $user): RedirectResponse
    {
        abort_unless(auth()->user()->isSuperAdmin(), 403);
        abort_unless($user->signup_method === 'admin', 403, 'Credentials can only be resent for admin panel users.');

        $this->issueCredentials($user);

        AuditLog::record('user.credentials_resent', $user);

        return back()->with('success', "New login credentials sent to {$user->email}.");
    }

    public function unlock(User $user): RedirectResponse
    {
        abort_unless(auth()->user()->isSuperAdmin(), 403);

        $user->resetLoginAttempts();
        AuditLog::record('user.unlocked', $user);

        AdminNotification::create([
            'triggered_by' => auth()->id(),
            'type' => 'account_unlocked',
            'message' => auth()->user()->name." unlocked {$user->name}'s account.",
        ]);

        return back()->with('success', "{$user->name}'s account has been unlocked.");
    }

    public function onlineStatus(Request $request): View
    {
        abort_unless(auth()->user()->isSuperAdmin(), 403);

        $threshold = now()->subMinutes(5)->timestamp;

        // Bulk fetch: avoid N+1 session queries
        $onlineIds = DB::table('sessions')
            ->whereNotNull('user_id')
            ->where('last_activity', '>=', $threshold)
            ->pluck('user_id')
            ->unique()
            ->flip()
            ->toArray();

        $sessionLastSeen = DB::table('sessions')
            ->whereNotNull('user_id')
            ->select('user_id', DB::raw('MAX(last_activity) as last_activity'))
            ->groupBy('user_id')
            ->pluck('last_activity', 'user_id');

        $users = User::where('role', '!=', 'superadmin')
            ->orderByDesc('last_active_at')
            ->paginate(40);

        $users->getCollection()->transform(function (User $user) use ($onlineIds, $sessionLastSeen, $threshold) {
            $webTime = isset($sessionLastSeen[$user->id])
                ? \Carbon\Carbon::createFromTimestamp($sessionLastSeen[$user->id])
                : null;
            $apiTime = $user->last_active_at;
            $lastSeen = collect([$webTime, $apiTime])->filter()->max();

            $user->is_currently_online = isset($onlineIds[$user->id])
                || ($apiTime && $apiTime->timestamp >= $threshold);

            $user->last_seen_text = $lastSeen
                ? ($lastSeen->timestamp >= $threshold
                    ? 'Online'
                    : ($lastSeen->gt(now()->subHour())
                        ? $lastSeen->diffForHumans()
                        : ($lastSeen->isToday()
                            ? 'Today at '.$lastSeen->format('H:i')
                            : $lastSeen->format('M d, Y H:i'))))
                : 'Never';

            return $user;
        });

        return view('pages.users.online-status', [
            'title' => 'User Online Status',
            'users' => $users,
        ]);
    }
}
