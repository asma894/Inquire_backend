# AdminView — Backend & Admin Dashboard

This is the Laravel side of AdminView, an intelligent data management platform. It does two jobs at once:

1. **A web admin dashboard** — where admins manage users, plans, subscriptions, payments, data providers and the AI configuration.
2. **A JSON API** — that powers the [Flutter mobile app](../../../projects/adminview_flutter), where end users connect their data and chat with it.

Built on Laravel 12 (PHP 8.3). The dashboard UI started from the TailAdmin template (Tailwind v4 + Alpine.js + Vite) and was extended from there.

## What's in here

### Admin dashboard (web)
- **User management** — create / edit / suspend users, resend credentials, see who's online, unlock locked-out accounts.
- **Roles & permissions** — role-based access using spatie/laravel-permission, with a superadmin tier.
- **Plans & subscriptions** — define plan tiers and limits, change/extend/cancel a user's subscription.
- **Payments** — review and approve/reject manual payments; Stripe handles the automated ones.
- **Data providers** — configure which sources users can connect (databases, APIs, Sheets, Firebase…).
- **AI configuration** — pick the active LLM provider, set a fallback, view aggregate usage. (Conversation *content* is deliberately not viewable by admins — only privacy-safe stats.)
- **Audit logs** and an account-lockout **security policy** screen.
- **Support tickets** and in-app notifications.

### Mobile API (`routes/api.php`)
- **Auth** — login, register, email-verification OTP, 2FA, password reset, Google social login (Sanctum tokens).
- **Datasets** — import Excel, connect Google Sheets / SQL database / external API / Firebase, preview rows, run analysis & insights.
- **Chat** — text Q&A over a dataset, plus voice (speech-to-text via Groq Whisper), and PDF export of a conversation.
- **Billing & subscriptions** — plans, trials, Stripe + Google Pay intents, invoices.
- **Usage** — per-plan limits on datasets / queries / exports.
- **Notifications, support tickets, and Pusher** private-channel auth for realtime.

## Stack

- **Laravel 12**, PHP 8.3, Sanctum (API tokens), Socialite (Google login)
- **spatie/laravel-permission** — roles & permissions
- **Stripe** — payments
- **Pusher** — realtime notifications
- **phpoffice/phpspreadsheet** — Excel import
- **barryvdh/laravel-dompdf** + **smalot/pdfparser** — PDF export / parsing
- **Frontend** — Tailwind CSS v4, Alpine.js, Vite
- **Testing** — Pest

## Running it locally

You'll need PHP 8.3+, Composer, Node 18+, and a database (works with MySQL or PostgreSQL; SQLite for quick local runs).

```bash
composer install
npm install

cp .env.example .env        # Windows: copy .env.example .env
php artisan key:generate

# set your DB credentials in .env, then:
php artisan migrate --seed
php artisan storage:link
```

Then start everything with the bundled dev script (server + queue + Vite + logs in one go):

```bash
composer run dev
```

The dashboard comes up at http://localhost:8000. The mobile app should point its `baseUrl` at `http://10.0.2.2:8000/api` (Android emulator) or your machine's LAN IP for a physical device.

### Default superadmin

`php artisan migrate --seed` seeds a single superadmin account you can sign in with:

| Email | Password |
|-------|----------|
| `asmagh2004@gmail.com` | `password` |

Change the password right after the first login (and before any real deployment).

### Things you'll want in `.env`

Besides the standard DB/app keys:

```env
# Stripe
STRIPE_KEY=
STRIPE_SECRET=

# Pusher (realtime)
PUSHER_APP_ID=
PUSHER_APP_KEY=
PUSHER_APP_SECRET=
PUSHER_APP_CLUSTER=

# Google login (Socialite)
GOOGLE_CLIENT_ID=
GOOGLE_CLIENT_SECRET=

# AI providers (at least one)
GROQ_API_KEY=
OPENAI_API_KEY=
# …claude / gemini / openrouter / deepseek keys as needed

# Used by the external cron that keeps the instance warm and runs the scheduler
CRON_SECRET=
```

## Scheduled jobs on free hosting

The app is deployed on Render's free tier (with a Neon Postgres database), which has no built-in cron or shell. To work around that there are two unauthenticated/token-guarded endpoints:

- `GET /api/ping` — a no-DB health check an external cron hits every ~10 min to stop the instance going cold.
- `GET /api/cron/tick?token=CRON_SECRET` — an external cron hits this every minute; it runs Laravel's scheduler (support reminders, subscription-expiry reminders, etc.). Hitting it also keeps the instance warm, so this one endpoint doubles as the keep-alive. The work it triggers is idempotent.

## Tests

```bash
composer run test
# or
php artisan test
```

## Project layout

Standard Laravel structure. The bits worth knowing:

```
app/
├── Http/Controllers/
│   ├── Api/          → everything the mobile app calls
│   └── (web)         → the admin dashboard controllers
├── Models/           → User, Plan, Subscription, Dataset, AiConfig, …
├── Services/         → AiProviderService (multi-LLM routing), etc.
resources/views/      → Blade templates for the dashboard
routes/
├── web.php           → admin dashboard
├── api.php           → mobile API
└── console.php
database/migrations/  → schema
```
