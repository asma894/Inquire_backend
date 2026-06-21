<?php

use App\Http\Controllers\Api\AuthApiController;
use App\Http\Controllers\Api\BillingController;
use App\Http\Controllers\Api\DatasetApiController;
use App\Http\Controllers\Api\DatasetProviderApiController;
use App\Http\Controllers\Api\PaymentApiController;
use App\Http\Controllers\Api\PlansApiController;
use App\Http\Controllers\Api\StripePaymentController;
use App\Http\Controllers\Api\SubscriptionApiController;
use App\Http\Controllers\Api\SupportApiController;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Route;

// ── Health / keep-alive ───────────────────────────────────────────────────────
// Hit by an external cron (e.g. cron-job.org) every ~10 min to keep the Render
// free instance warm and avoid 30–50s cold starts. No auth, no DB access.
Route::get('/ping', fn () => response()->json(['ok' => true, 'time' => now()->toIso8601String()]));

// ── Scheduler tick (free-tier cron replacement) ───────────────────────────────
// Render free has no Cron Jobs / Shell, so an external cron (cron-job.org) hits
// this every minute with ?token=CRON_SECRET. It runs Laravel's scheduler, which
// fires whatever is due (support reminders, subscription-expiry reminders, …).
// Hitting it also keeps the instance warm — so this single cron doubles as the
// keep-alive. Token-protected; the work it triggers is idempotent (deduped).
Route::get('/cron/tick', function (\Illuminate\Http\Request $request) {
    $secret = config('app.cron_secret');
    if (! $secret || ! hash_equals($secret, (string) $request->query('token'))) {
        return response()->json(['message' => 'Forbidden'], 403);
    }

    Artisan::call('schedule:run');

    return response()->json(['ok' => true, 'ran_at' => now()->toIso8601String()]);
});

// ── Public routes ─────────────────────────────────────────────────────────────
Route::prefix('auth')->group(function () {
    // Core auth
    Route::post('/check-email', [AuthApiController::class, 'checkEmail']);
    Route::post('/login', [AuthApiController::class, 'login']);
    Route::post('/register', [AuthApiController::class, 'register']);
    Route::post('/social-login', \App\Http\Controllers\Api\SocialLoginController::class);

    // Email verification OTP
    Route::post('/verify-email', [AuthApiController::class, 'verifyEmail']);
    Route::post('/resend-email-otp', [AuthApiController::class, 'resendEmailOtp']);

    // Forgot password OTP flow
    Route::post('/forgot-password', [AuthApiController::class, 'forgotPassword']);
    Route::post('/verify-reset-otp', [AuthApiController::class, 'verifyResetOtp']);
    Route::post('/reset-password', [AuthApiController::class, 'resetPassword']);

    // Two-factor authentication
    Route::post('/verify-2fa', [AuthApiController::class, 'verify2fa']);
    Route::post('/resend-2fa-otp', [AuthApiController::class, 'resend2faOtp']);
});

// ── Protected routes ──────────────────────────────────────────────────────────
Route::middleware('auth:sanctum')->group(function () {

    // Auth
    Route::post('/auth/logout', [AuthApiController::class, 'logout']);
    Route::get('/auth/me', [AuthApiController::class, 'me']);
    Route::post('/auth/toggle-2fa', [AuthApiController::class, 'toggle2fa']);

    // Profile
    Route::patch('/profile', [\App\Http\Controllers\Api\ProfileApiController::class, 'update']);
    Route::post('/profile/change-password', [\App\Http\Controllers\Api\ProfileApiController::class, 'changePassword']);
    Route::post('/profile/avatar', [\App\Http\Controllers\Api\ProfileApiController::class, 'uploadAvatar']);
    Route::patch('/profile/2fa', [\App\Http\Controllers\Api\ProfileApiController::class, 'toggle2fa']);

    // Home
    Route::get('/home/stats', [\App\Http\Controllers\Api\HomeController::class, 'stats']);
    Route::get('/home/datasets', [\App\Http\Controllers\Api\HomeController::class, 'datasets']);

    // Usage & plan limits
    Route::get('/usage', [\App\Http\Controllers\Api\UsageController::class, 'show']);

    // Datasets — specific routes MUST come before {id} wildcard
    Route::get('/datasets', [\App\Http\Controllers\Api\DatasetApiController::class, 'index']);
    Route::post('/datasets/import-excel', [\App\Http\Controllers\Api\DatasetApiController::class, 'importExcel']);
    Route::post('/datasets/connect-sheets', [\App\Http\Controllers\Api\DatasetApiController::class, 'connectSheets']);
    Route::get('/datasets/{id}/preview', [\App\Http\Controllers\Api\DatasetApiController::class, 'preview']);
    Route::get('/datasets/{id}/rows', [\App\Http\Controllers\Api\DatasetApiController::class, 'rows']);
    Route::get('/datasets/{id}/analyse', [\App\Http\Controllers\Api\PredictiveController::class, 'analyse']);
    Route::get('/datasets/{id}/insights', [\App\Http\Controllers\Api\InsightsController::class, 'insights']);
    Route::delete('/datasets/{id}', [\App\Http\Controllers\Api\DatasetApiController::class, 'destroy']);
    Route::post('/datasets/connect-database', [\App\Http\Controllers\Api\DatasetApiController::class, 'connectDatabase']);
    Route::post('/datasets/connect-api', [\App\Http\Controllers\Api\DatasetApiController::class, 'connectApi']);
    Route::post('/datasets/connect-firebase', [DatasetApiController::class, 'connectFirebase']);

    // Chat — text
    Route::post('/chat/message', [\App\Http\Controllers\Api\ChatController::class, 'sendMessage']);
    Route::get('/chat/conversations', [\App\Http\Controllers\Api\ChatController::class, 'conversations']);
    Route::get('/chat/conversations/{id}', [\App\Http\Controllers\Api\ChatController::class, 'getConversation']);
    Route::delete('/chat/conversations/{id}', [\App\Http\Controllers\Api\ChatController::class, 'deleteConversation']);
    Route::post('/chat/conversations/{id}/export-pdf', [\App\Http\Controllers\Api\PdfExportController::class, 'export']);

    // Chat — voice (STT via Groq Whisper)
    Route::post('/chat/voice', [\App\Http\Controllers\Api\VoiceController::class, 'transcribeAndChat']);
    Route::post('/chat/voice/transcribe-only', [\App\Http\Controllers\Api\VoiceController::class, 'transcribeOnly']);

    // providers
    Route::get('/providers', [DatasetProviderApiController::class, 'index'])->name('api.providers.index');

    Route::get('/providers/{slug}', [DatasetProviderApiController::class, 'show'])->name('api.providers.show');

    // Billing
    Route::get('/billing/invoices', [BillingController::class, 'invoices']);
    Route::get('/billing/summary', [BillingController::class, 'summary']);

    // Plans (for payment screen)
    Route::get('/plans', [PlansApiController::class, 'index']);

    // Payments — mock card (admin approves non-test) + Stripe / Google Pay
    Route::post('/payments', [PaymentApiController::class, 'store']);
    Route::get('/payments/stripe/config', [StripePaymentController::class, 'config']);
    Route::post('/payments/stripe/intent', [StripePaymentController::class, 'createIntent']);
    Route::post('/payments/stripe/confirm', [StripePaymentController::class, 'confirm']);

    // Subscriptions
    Route::get('/subscriptions/current', [SubscriptionApiController::class, 'current']);
    Route::post('/subscriptions/trial', [SubscriptionApiController::class, 'startTrial']);
    Route::post('/subscriptions/cancel', [SubscriptionApiController::class, 'cancel']);

    // Notifications (mobile)
    Route::get('/notifications', [\App\Http\Controllers\Api\NotificationApiController::class, 'index']);
    Route::get('/notifications/unread-count', [\App\Http\Controllers\Api\NotificationApiController::class, 'unreadCount']);
    Route::post('/notifications/mark-all', [\App\Http\Controllers\Api\NotificationApiController::class, 'markAllRead']);
    Route::post('/notifications/{notification}/mark-read', [\App\Http\Controllers\Api\NotificationApiController::class, 'markRead']);

    // Workspace contacts (who the mobile client can direct support tickets to)
    Route::get('/contacts', [\App\Http\Controllers\Api\WorkspaceContactApiController::class, 'index']);

    // Support
    Route::get('/support', [SupportApiController::class, 'index']);
    Route::post('/support', [SupportApiController::class, 'store']);
    Route::get('/support/{ticket}/messages', [SupportApiController::class, 'messages']);
    Route::post('/support/{ticket}/reply', [SupportApiController::class, 'reply']);

    // Pusher private channel auth for mobile
    Route::post('/broadcasting/auth', function (\Illuminate\Http\Request $request) {
        $pusher = new \Pusher\Pusher(
            config('broadcasting.connections.pusher.key'),
            config('broadcasting.connections.pusher.secret'),
            config('broadcasting.connections.pusher.app_id'),
            ['cluster' => config('broadcasting.connections.pusher.options.cluster')]
        );
        $auth = $pusher->authorizeChannel($request->channel_name, $request->socket_id);

        return response($auth, 200)->header('Content-Type', 'application/json');
    });
});
