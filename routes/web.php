<?php

use App\Http\Controllers\AdminManagementController;
use App\Http\Controllers\AppNotificationController;
use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\Auth\AccountUnlockController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\Auth\SocialiteController;
use App\Http\Controllers\DatasetProviderController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\PlanController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\SubscriptionController;
use App\Http\Controllers\SupportController;
use App\Http\Controllers\UserManagementController;
use Illuminate\Support\Facades\Route;

// ─── Account unlock via signed email link (accessible while locked out) ───────
Route::get('/auth/unlock/{user}', [AccountUnlockController::class, 'unlock'])
    ->name('auth.unlock')
    ->middleware('signed');

// ─── Guest ────────────────────────────────────────────────────────────────────
Route::middleware('guest')->group(function () {
    Route::get('/signin', fn () => view('pages.auth.signin', ['title' => 'Sign In']))->name('login');
    Route::post('/signin', [AuthenticatedSessionController::class, 'store'])->name('signin.post')->middleware('throttle:10,1');

    Route::get('/signup', fn () => view('pages.auth.signup', ['title' => 'Sign Up']))->name('register');
    Route::post('/signup', [RegisteredUserController::class, 'store'])->name('signup.post');

    Route::get('/forgot-password', [PasswordResetLinkController::class, 'create'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetLinkController::class, 'store'])->name('password.email');
    Route::get('/reset-password/{token}', [\App\Http\Controllers\Api\PasswordResetController::class, 'showForm'])->name('password.reset');
    Route::post('/reset-password', [\App\Http\Controllers\Api\PasswordResetController::class, 'reset'])->name('password.update');

    Route::get('/auth/{provider}/redirect', [SocialiteController::class, 'redirect'])
        ->name('socialite.redirect')->where('provider', 'google|twitter');
    Route::get('/auth/{provider}/callback', [SocialiteController::class, 'callback'])
        ->name('socialite.callback')->where('provider', 'google|twitter');
});

// ─── Logout ───────────────────────────────────────────────────────────────────
Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])
    ->middleware('auth')->name('logout');

// ─── Protected (approved + active users) ─────────────────────────────────────
Route::middleware(['auth', 'approved'])->group(function () {

    Route::get('/', [\App\Http\Controllers\DashboardController::class, 'index'])->name('dashboard');
    // Profile
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile');
    Route::post('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::post('/profile/2fa', [ProfileController::class, 'toggle2fa'])->name('profile.2fa.toggle');
    Route::post('/profile/notifications', [ProfileController::class, 'toggleNotifications'])->name('profile.notifications.toggle');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // Notifications
    Route::post('/notifications/mark-all-read', [NotificationController::class, 'markAllRead'])
        ->name('notifications.mark-all-read');

    // ── User Management ───────────────────────────────────────────────────────
    Route::resource('users', UserManagementController::class)->except(['show']);
    Route::patch('/users/{user}/toggle-status', [UserManagementController::class, 'toggleStatus'])
        ->name('users.toggle-status');
    Route::post('/users/{user}/resend-credentials', [UserManagementController::class, 'resendCredentials'])
        ->name('users.resend-credentials');
    Route::get('/users/online-status', [UserManagementController::class, 'onlineStatus'])
        ->name('users.online-status');

    // ── Role Management ───────────────────────────────────────────────────────
    Route::get('/roles', [RoleController::class, 'index'])->name('roles.index');
    Route::get('/roles/create', [RoleController::class, 'create'])->name('roles.create');
    Route::post('/roles', [RoleController::class, 'store'])->name('roles.store');
    Route::delete('/roles/{role}', [RoleController::class, 'destroy'])->name('roles.destroy');
    Route::get('/roles/{role}/permissions', [RoleController::class, 'permissions'])->name('roles.permissions');
    Route::patch('/roles/{role}/permissions', [RoleController::class, 'updatePermissions'])->name('roles.permissions.update');

    // ── Audit Logs ────────────────────────────────────────────────────────────
    Route::get('/audit-logs', [AuditLogController::class, 'index'])->name('audit-logs.index');

    // ── Admin Management (superadmin only) ────────────────────────────────────
    Route::middleware('superadmin')->group(function () {
        Route::get('/admin-management', [AdminManagementController::class, 'index'])->name('admin-management.index');
        Route::patch('/admin-management/{user}/toggle-status', [AdminManagementController::class, 'toggleStatus'])->name('admin-management.toggle-status');
        Route::patch('/admin-management/{user}/unlock', [AdminManagementController::class, 'unlock'])->name('admin-management.unlock');
        Route::get('/admin-management/{user}/edit', [AdminManagementController::class, 'edit'])->name('admin-management.edit');
        Route::patch('/admin-management/{user}', [AdminManagementController::class, 'update'])->name('admin-management.update');
        Route::delete('/admin-management/{user}', [AdminManagementController::class, 'destroy'])->name('admin-management.destroy');
        // Providers
        Route::get('/providers', [DatasetProviderController::class, 'index'])->name('providers.index');
        Route::get('/providers/create', [DatasetProviderController::class, 'create'])->name('providers.create');
        Route::post('/providers', [DatasetProviderController::class, 'store'])->name('providers.store');
        Route::get('/providers/{provider}/edit', [DatasetProviderController::class, 'edit'])->name('providers.edit');
        Route::put('/providers/{provider}', [DatasetProviderController::class, 'update'])->name('providers.update');
        Route::delete('/providers/{provider}', [DatasetProviderController::class, 'destroy'])->name('providers.destroy');
        Route::patch('/providers/{provider}/toggle-enabled', [DatasetProviderController::class, 'toggleEnabled'])->name('providers.toggle-enabled');

        // Plans
        Route::get('/plans', [PlanController::class, 'index'])->name('plans.index');
        Route::get('/plans/{plan}/edit', [PlanController::class, 'edit'])->name('plans.edit');
        Route::patch('/plans/{plan}', [PlanController::class, 'update'])->name('plans.update');
        Route::patch('/plans/{plan}/toggle-active', [PlanController::class, 'toggleActive'])->name('plans.toggle-active');

        // Subscriptions
        Route::get('/subscriptions', [SubscriptionController::class, 'index'])->name('subscriptions.index');
        Route::get('/subscriptions/{user}', [SubscriptionController::class, 'show'])->name('subscriptions.show');
        Route::post('/subscriptions/{user}/change-plan', [SubscriptionController::class, 'changePlan'])->name('subscriptions.change-plan');
        Route::post('/subscriptions/{user}/extend', [SubscriptionController::class, 'extend'])->name('subscriptions.extend');
        Route::post('/subscriptions/{user}/cancel', [SubscriptionController::class, 'cancel'])->name('subscriptions.cancel');

        // Payments
        Route::get('/payments', [PaymentController::class, 'index'])->name('payments.index');
        Route::post('/payments/{payment}/approve', [PaymentController::class, 'approve'])->name('payments.approve');
        Route::post('/payments/{payment}/reject', [PaymentController::class, 'reject'])->name('payments.reject');

        // Security Settings (account-lockout policy)
        Route::get('/security', [\App\Http\Controllers\SecuritySettingsController::class, 'index'])->name('security.index');
        Route::patch('/security', [\App\Http\Controllers\SecuritySettingsController::class, 'update'])->name('security.update');

    });

    // ── Dataset Management ────────────────────────────────────────────────────
    Route::get('/datasets', [\App\Http\Controllers\DatasetController::class, 'index'])->name('datasets.index');
    Route::post('/datasets/upload', [\App\Http\Controllers\DatasetController::class, 'upload'])->name('datasets.upload');
    Route::delete('/datasets/{id}', [\App\Http\Controllers\DatasetController::class, 'destroy'])->name('datasets.destroy');

    // ── AI Management ─────────────────────────────────────────────────────────
    Route::get('/ai-config', [\App\Http\Controllers\AiConfigController::class, 'index'])->name('ai-config.index');
    Route::patch('/ai-config', [\App\Http\Controllers\AiConfigController::class, 'update'])->name('ai-config.update');
    Route::post('/ai-config/toggle', [\App\Http\Controllers\AiConfigController::class, 'toggle'])->name('ai-config.toggle');
    Route::post('/ai-config/reset-counters', [\App\Http\Controllers\AiConfigController::class, 'resetCounters'])->name('ai-config.reset-counters');
    Route::post('/ai-config/clear-error', [\App\Http\Controllers\AiConfigController::class, 'clearError'])->name('ai-config.clear-error');
    Route::delete('/ai-config/conversations/{conversation}', [\App\Http\Controllers\AiConfigController::class, 'deleteConversation'])->name('ai-config.delete-conversation');
    Route::get('/ai-config/stats', [\App\Http\Controllers\AiConfigController::class, 'stats'])->name('ai-config.stats');

    // ── Provider management ───────────────────────────────────────────────────
    Route::post('/ai-config/providers/{slug}/update', [\App\Http\Controllers\AiConfigController::class, 'updateProvider'])->name('ai-config.provider.update');
    Route::post('/ai-config/providers/{slug}/activate', [\App\Http\Controllers\AiConfigController::class, 'activateProvider'])->name('ai-config.provider.activate');
    Route::post('/ai-config/fallback', [\App\Http\Controllers\AiConfigController::class, 'setFallback'])->name('ai-config.fallback');

    // ── Other pages ───────────────────────────────────────────────────────────
    Route::get('/calendar', fn () => view('pages.calender', ['title' => 'Calendar']))->name('calendar');
    Route::get('/form-elements', fn () => view('pages.form.form-elements', ['title' => 'Form Elements']))->name('form-elements');
    Route::get('/basic-tables', fn () => view('pages.tables.basic-tables', ['title' => 'Basic Tables']))->name('basic-tables');
    Route::get('/blank', fn () => view('pages.blank', ['title' => 'Blank']))->name('blank');
    Route::get('/error-404', fn () => view('pages.errors.error-404', ['title' => '404 Error']))->name('error-404');
    Route::get('/line-chart', fn () => view('pages.chart.line-chart', ['title' => 'Line Chart']))->name('line-chart');
    Route::get('/bar-chart', fn () => view('pages.chart.bar-chart', ['title' => 'Bar Chart']))->name('bar-chart');

    Route::patch('/users/{user}/unlock', [UserManagementController::class, 'unlock'])->name('users.unlock');

    // AI Usage — aggregate, privacy-safe analytics only. Conversation content is
    // intentionally NOT viewable by admins (user privacy).
    Route::get('/ai-logs', [\App\Http\Controllers\AiLogsController::class, 'index'])->name('ai-logs.index');

    // ── Support ───────────────────────────────────────────────────────────────────
    Route::get('/support', [SupportController::class, 'index'])->name('support.index');
    Route::get('/support/{ticket}', [SupportController::class, 'show'])->name('support.show');
    Route::get('/support/{ticket}/poll', [SupportController::class, 'poll'])->name('support.poll');
    Route::post('/support/{ticket}/reply', [SupportController::class, 'reply'])->name('support.reply');
    Route::patch('/support/{ticket}/status', [SupportController::class, 'updateStatus'])->name('support.status');
    Route::patch('/support/{ticket}/assign', [SupportController::class, 'assign'])->name('support.assign');
    Route::delete('/support/{ticket}', [SupportController::class, 'destroy'])->name('support.destroy');

    // ___Notifications______________________________________________________
    Route::get('/notifications', [AppNotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/mark-all', [AppNotificationController::class, 'markAllRead'])->name('notifications.mark-all');
    Route::get('/notifications/{notification}/read', [AppNotificationController::class, 'markRead'])->name('notifications.read');
    Route::get('/notifications/unread-count', [AppNotificationController::class, 'unreadCount'])->name('notifications.unread-count');
});
