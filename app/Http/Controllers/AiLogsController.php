<?php

namespace App\Http\Controllers;

use App\Models\AiConfig;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AiLogsController extends Controller
{
    private function guard(string $permission = 'ai.logs.view'): void
    {
        $user = auth()->user();
        abort_unless($user->isSuperAdmin() || $user->hasPermissionTo($permission), 403);
    }

    public function index(Request $request): View
    {
        $this->guard();

        // ── Aggregate, privacy-safe stats only (no conversation content) ───────
        $totalConversations = Conversation::count();
        $totalMessages = Message::count();
        $totalTokens = Message::sum('tokens_used');
        $activeUsers = Conversation::distinct('user_id')->count('user_id');

        $providerStats = Conversation::selectRaw('provider, COUNT(*) as count')
            ->groupBy('provider')
            ->orderByDesc('count')
            ->get();

        $modelStats = Message::where('role', 'assistant')
            ->whereNotNull('model')
            ->selectRaw('model, COUNT(*) as count, SUM(tokens_used) as tokens')
            ->groupBy('model')
            ->orderByDesc('count')
            ->get();

        // ── Daily usage (last 14 days) ────────────────────────────────────
        $dailyUsage = Conversation::selectRaw('DATE(created_at) as date, COUNT(*) as count')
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
            $chartData[] = $dailyUsage[$date]->count ?? 0;
        }

        return view('pages.ai.ai_logs', [
            'title' => 'AI Usage',
            'totalConversations' => $totalConversations,
            'totalMessages' => $totalMessages,
            'totalTokens' => number_format($totalTokens),
            'activeUsers' => $activeUsers,
            'providerStats' => $providerStats,
            'modelStats' => $modelStats,
            'chartLabels' => $chartLabels,
            'chartData' => $chartData,
            'quotas' => $this->buildQuotas(),
        ]);
    }

    /**
     * Tokens/requests this app recorded *today* per provider, against the
     * configured free-tier limits — so admins can see how much is left.
     *
     * @return array<int, array<string, mixed>>
     */
    private function buildQuotas(): array
    {
        $limits = config('ai_limits', []);

        // Usage today, grouped by the provider that served each assistant reply.
        $usageToday = Message::query()
            ->where('messages.role', 'assistant')
            ->whereDate('messages.created_at', today())
            ->join('conversations', 'conversations.id', '=', 'messages.conversation_id')
            ->selectRaw('conversations.provider as provider, '
                .'SUM(messages.tokens_used) as tokens, COUNT(*) as requests')
            ->groupBy('conversations.provider')
            ->get()
            ->keyBy('provider');

        // Show the configured active + fallback providers, plus anything used today.
        $superAdmin = User::where('role', 'superadmin')->where('status', 'active')->first();
        $config = $superAdmin ? AiConfig::forUser($superAdmin->id) : AiConfig::current();

        $providers = collect([$config->getActiveProvider(), $config->getFallbackProvider()])
            ->filter()
            ->merge($usageToday->keys())
            ->unique()
            ->values();

        return $providers->map(function (string $p) use ($limits, $usageToday, $config) {
            $lim = $limits[$p] ?? [];
            $row = $usageToday[$p] ?? null;
            $tokens = (int) ($row->tokens ?? 0);
            $requests = (int) ($row->requests ?? 0);

            $model = $config->{"{$p}_model"} ?? ($lim['default_model'] ?? null);

            return [
                'provider' => $p,
                'label' => $lim['label'] ?? ucfirst($p),
                'model' => $model ?: '—',
                'is_active' => $p === $config->getActiveProvider(),
                'is_fallback' => $p === $config->getFallbackProvider(),
                'tokens_today' => $tokens,
                'requests_today' => $requests,
                'tpd' => $lim['tpd'] ?? null,
                'rpd' => $lim['rpd'] ?? null,
                'tpm' => $lim['tpm'] ?? null,
                'rpm' => $lim['rpm'] ?? null,
            ];
        })->all();
    }
}
