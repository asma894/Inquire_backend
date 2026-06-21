<?php

namespace App\Http\Controllers;

use App\Models\Conversation;
use App\Models\Dataset;
use App\Models\Subscription;
use App\Models\SupportTicket;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Spatie\Permission\Models\Role;

class DashboardController extends Controller
{
    public function index(): View
    {
        $user = auth()->user();
        $isSuperAdmin = $user->isSuperAdmin();

        // ── User stats ────────────────────────────────────────────────────────
        $totalUsers = User::where('role', '!=', 'superadmin')->count();
        $activeUsers = User::where('role', '!=', 'superadmin')->where('status', 'active')->count();
        $inactiveUsers = User::where('role', '!=', 'superadmin')->where('status', 'inactive')->count();
        $totalRoles = Role::where('name', '!=', 'superadmin')->count();

        // ── Mobile users ──────────────────────────────────────────────────────
        $mobileUsers = User::whereIn('signup_method', ['email', 'google', 'twitter'])->count();
        $onlineNow = DB::table('sessions')
            ->where('last_activity', '>=', now()->subMinutes(5)->timestamp)
            ->whereNotNull('user_id')
            ->count();

        // ── AI stats ──────────────────────────────────────────────────────────
        $totalConversations = Conversation::count();
        $totalMessages = DB::table('messages')->count();
        $todayConversations = Conversation::whereDate('created_at', today())->count();

        // ── Daily conversations last 14 days ──────────────────────────────────
        $dailyConversations = Conversation::selectRaw('DATE(created_at) as date, COUNT(*) as count')
            ->where('created_at', '>=', now()->subDays(13))
            ->groupBy('date')
            ->orderBy('date')
            ->get()
            ->keyBy('date');

        $chartLabels = [];
        $chartData = [];
        for ($i = 13; $i >= 0; $i--) {
            $date = now()->subDays($i)->format('Y-m-d');
            $chartLabels[] = now()->subDays($i)->format('M d');
            $chartData[] = $dailyConversations[$date]->count ?? 0;
        }

        // ── Support stats ─────────────────────────────────────────────────────
        $openTickets = SupportTicket::where('status', 'open')->count();
        $totalTickets = SupportTicket::count();

        // ── Subscription stats ────────────────────────────────────────────────
        $activeSubscriptions = Subscription::whereIn('status', ['active', 'trialing'])->count();

        // ── Dataset stats ─────────────────────────────────────────────────────
        $totalDatasets = Dataset::count();

        // ── New users last 7 days ─────────────────────────────────────────────
        $newUsersThisWeek = User::whereIn('signup_method', ['email', 'google', 'twitter'])
            ->where('created_at', '>=', now()->subDays(7))
            ->count();

        // ── Recent users ──────────────────────────────────────────────────────
        $recentUsers = User::where('role', '!=', 'superadmin')
            ->with('roles')
            ->latest()
            ->take(8)
            ->get();

        // ── Roles overview ────────────────────────────────────────────────────
        $roles = Role::where('name', '!=', 'superadmin')
            ->withCount('users')
            ->get();

        return view('pages.dashboard.ecommerce', compact(
            'user', 'isSuperAdmin',
            'totalUsers', 'activeUsers', 'inactiveUsers', 'totalRoles',
            'mobileUsers', 'onlineNow',
            'totalConversations', 'totalMessages', 'todayConversations',
            'chartLabels', 'chartData',
            'openTickets', 'totalTickets',
            'activeSubscriptions', 'totalDatasets',
            'newUsersThisWeek', 'recentUsers', 'roles',
        ));
    }
}
