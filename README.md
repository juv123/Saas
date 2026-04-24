# SaaS Platform

A multi-tenant content SaaS built on **Laravel 12 + Livewire 4 + Flux UI + Tailwind CSS v3**, featuring role-based dashboards (Admin / Creator / Subscriber), premium posts with likes & comments, Stripe-ready subscription plans, and an integrated **OpenAI-powered AI Assistant** module for content generation, sentiment analysis, summarization and SEO metadata.

---

## Table of Contents

1. [Tech Stack](#tech-stack)
2. [Core Features](#core-features)
3. [Application Architecture](#application-architecture)
4. [User Roles & Access](#user-roles--access)
5. [Data Model](#data-model)
6. [AI Assistant Module](#ai-assistant-module)
7. [Subscription Billing](#subscription-billing)
8. [Routes](#routes)
9. [Installation](#installation)
10. [Environment Variables](#environment-variables)
11. [Running the App](#running-the-app)
12. [Testing](#testing)
13. [Project Structure](#project-structure)
14. [Troubleshooting](#troubleshooting)
15. [License](#license)

---

## Tech Stack

| Layer        | Technology                                              |
|--------------|---------------------------------------------------------|
| Runtime      | PHP **8.2+**                                            |
| Framework    | Laravel **12**                                          |
| Auth         | Laravel **Fortify** (+ TwoFactorAuthenticatable)        |
| UI           | **Livewire 4**, **Livewire Flux (free)**, **Alpine.js** |
| Styling      | **Tailwind CSS v3**                                     |
| Build        | **Vite 7**                                              |
| Database     | **MySQL 8** (default, port `3307`) or **SQLite**        |
| Payments     | **Stripe** (`stripe/stripe-php ^20.0`) — wired, simulated checkout |
| AI Provider  | **OpenAI** Chat Completions API                         |
| Testing      | **Pest 3** + PHPUnit 11                                 |
| Code Style   | **Laravel Pint**                                        |

---

## Core Features

- **Role-based dashboards** for `admin`, `creator`, and `subscriber` users.
- **Post management** — creators publish posts with optional `media`, marked free or `is_premium`.
- **Engagement** — subscribers can like (`post_likes` pivot) and comment on posts.
- **Premium content gate** — `is_premium` posts are gated behind active subscriptions.
- **Subscription plans** — Free, Pro, Business. Stripe-ready with simulated payment flow for local dev.
- **Admin console** — user CRUD (with search + role filter), post moderation, platform stats.
- **AI Assistant** — `/ai/assistant` Livewire page plus JSON API for text generation, post idea generation, sentiment analysis, summarization, and SEO metadata.
- **Email & 2FA** — Fortify-powered authentication with two-factor support and email verification.
- **Notifications** — `UserCreated`, `CommentNotification` via Laravel's notification system.
- **Policies & gates** — `PostPolicy`, `UserPolicy`, `CommentPolicy` with custom `AuthServiceProvider`.
- **Throttle & cache** — per-user AI rate limiting, optional response caching, 429/Retry-After handling.

---

## Application Architecture

```
Browser ──► Livewire 4 Components / Blade (Flux UI + Tailwind)
                │
                ▼
        Laravel 12 HTTP Layer
     (middleware: auth, verified, role:{admin|creator|subscriber})
                │
   ┌────────────┼─────────────────────────────┐
   ▼            ▼                             ▼
Controllers  Livewire actions            AIService ──► OpenAI /v1/chat/completions
   │            │                             │
   └──────┬─────┘                             │
          ▼                                   ▼
     Eloquent Models                   ai_requests / ai_generated_contents
     (Users, Posts, Comments,
      Plans, Subscriptions, AI…)
          │
          ▼
    MySQL 8 (or SQLite)
```

- **Middleware** — a custom `RoleMiddleware` (aliased as `role`) is registered in `bootstrap/app.php`. It redirects unauthenticated users to login and `abort(403)` on role mismatch.
- **Service layer** — `App\Services\AIService` encapsulates all outbound OpenAI calls.
- **Livewire 4** — stateful components (e.g. `App\Livewire\AIAssistant`) render server-driven reactive UI without JS frameworks.
- **Flux UI** — the free component library is used throughout Blade/Livewire views for buttons, forms, modals, etc.

---

## User Roles & Access

The `users.role` column drives access control. Three roles are supported:

| Role         | Default Landing             | Capabilities                                                             |
|--------------|-----------------------------|--------------------------------------------------------------------------|
| `admin`      | `/admin/dashboard`          | Manage users, moderate posts, view platform stats, AI usage analytics    |
| `creator`    | `/creator/dashboard`        | CRUD their own posts, view post stats, use AI Assistant                  |
| `subscriber` | `/subscriber/dashboard`     | Browse posts (premium gated by subscription), like, comment, subscribe   |

The `/dashboard` route inspects `Auth::user()->role` and redirects to the appropriate role-specific dashboard.

---

## Data Model

Key Eloquent models and their relationships:

| Model                 | File                                    | Purpose                                                 |
|-----------------------|-----------------------------------------|---------------------------------------------------------|
| `User`                | `app/Models/User.php`                   | Fortify auth + 2FA, `role`, `is_subscribed`             |
| `Post`                | `app/Models/Post.php`                   | Belongs to User, has many Comments, belongs-to-many User via `post_likes` |
| `Comment`             | `app/Models/Comment.php`                | Belongs to Post & User                                  |
| `Plan`                | `app/Models/Plan.php`                   | Subscription plan (Free, Pro, Business) with `features` JSON + Stripe price id |
| `Subscription`        | `app/Models/Subscription.php`           | Belongs to User + Plan; tracks `status`, `started_at`, `expires_at` |
| `AIRequest`           | `app/Models/AIRequest.php`              | Every AI call (type, prompt, response, tokens, status)  |
| `AIGeneratedContent`  | `app/Models/AIGeneratedContent.php`     | Persisted AI outputs (e.g. post suggestions)            |

### Migrations included

- `0001_01_01_000000_create_users_table.php`
- `0001_01_01_000001_create_cache_table.php`
- `0001_01_01_000002_create_jobs_table.php`
- `2025_08_14_170933_add_two_factor_columns_to_users_table.php`
- `2026_03_03_112005_add_role_to_user_table.php`
- `2026_03_04_170941_create_posts_table.php`
- `2026_03_05_102629_add_is_subscribed_to_users_table.php`
- `2026_03_05_124618_create_comments_table.php`
- `2026_03_15_173555_add_media_to_posts_table.php`
- `2026_04_01_063957_create_plans_table.php`
- `2026_04_01_064009_create_subscriptions_table.php`
- `2026_04_11_041413_create_ai_requests_table.php`
- `2026_04_11_041441_create_ai_generated_contents_table.php`
- `2026_04_21_000001_create_post_likes_table.php`

### Seeded data (`DatabaseSeeder`)

- 3 plans: **Free** ($0), **Pro** ($9.99), **Business** ($29.99).
- 1 admin (`admin@example.com`).
- 3 creators with 5 posts each and 2–5 comments per post.
- 10 subscribed subscribers with random comments.
- 5 unsubscribed subscribers.

---

## AI Assistant Module

All AI work runs **inline on the HTTP request** (Livewire action or JSON API) — there is no background queue worker dedicated to AI. The single external dependency is OpenAI's **Chat Completions** endpoint.

### Features

1. **Text Generation** — freeform prompt, tunable `temperature` / `max_tokens`.
2. **Post Suggestions** — returns 3 titled ideas (title/description/tags) as structured JSON.
3. **Sentiment Analysis** — returns `{sentiment, confidence, emotions[]}`.
4. **Content Summarization** — prose summary in ≤ N words.
5. **SEO Metadata** — returns `{meta_title (≤60), meta_description (≤160), keywords[5-10]}`.
6. **Translation** — translates text to a target language.
7. **Usage Tracking** — every request is persisted to `ai_requests`; admins see aggregate stats.

### Request pipeline (inside `AIService::makeRequest()`)

Order matters:

1. **Testing short-circuit** — if `APP_ENV=local` **and** `OPENAI_TESTING_MODE=true`, returns a mock reply (no HTTP call).
2. **Per-user throttle** — cache key `ai_rate_limit_{userId}`; honours `OPENAI_RATE_LIMIT_SECONDS`.
3. **Optional response cache** — `OPENAI_CACHE_RESPONSES=true` caches identical successful payloads.
4. **OpenAI call** — `POST {OPENAI_BASE_URL}/chat/completions` with `Authorization: Bearer {OPENAI_API_KEY}`.
5. **HTTP 2xx** — parse JSON, (optionally) cache, persist the `AIRequest`, return `{success: true, data}`.
6. **HTTP 429** — detects `insufficient_quota` (fail fast with billing message); otherwise parses `Retry-After` header / `error.message` (`try again in 20s`), sleeps up to `OPENAI_MAX_429_SLEEP_SECONDS`, retries up to 3 times, then returns `rate_limited`.
7. **HTTP 401 / 402 / other** — returns structured `auth_error` / `quota_exceeded` / generic errors. **Failures are not cached.**

### Two entry points

- **Livewire UI** — `GET /ai/assistant` → `App\Livewire\AIAssistant` → `AIService` directly.
- **JSON API** — all `POST` routes under `/ai/*` go through `App\Http\Controllers\AIController`, which creates a `pending` `AIRequest`, calls the service, then updates the row with `success` / `failed` and metadata.

See [`AI_MODULE_README.md`](AI_MODULE_README.md) for full endpoint examples.

---

## Subscription Billing

Implemented in `App\Http\Controllers\SubscriptionController`:

- `GET /subscriptions/plans` — public listing of active plans.
- `GET /subscriptions/checkout/{plan}` — auth-guarded checkout view.
- `POST /subscriptions/{plan}` — **Free plan** subscribes instantly; paid plans redirect to checkout.
- `POST /subscriptions/{plan}/payment` — placeholder payment processor (Stripe PHP SDK is installed but payment is currently simulated: it marks the subscription `active`, sets `started_at = now()`, `expires_at = now()->addMonth()`, generates a fake `stripe_subscription_id`).
- `DELETE /subscriptions` — cancels the active subscription and flips `users.is_subscribed = false`.

To enable real Stripe charges, replace the `TODO` block in `processPayment()` with a Stripe `PaymentIntent` / `Checkout Session` flow and persist the real `stripe_subscription_id`.

---

## Routes

### Public

| Method | URI                         | Purpose                     |
|--------|-----------------------------|-----------------------------|
| GET    | `/`                         | Welcome page                |
| GET    | `/subscriptions/plans`      | Browse subscription plans   |
| GET    | `/up`                       | Health check                |

### Authenticated

| Method | URI                                      | Notes                                    |
|--------|------------------------------------------|------------------------------------------|
| GET    | `/dashboard`                             | Redirects by role                        |
| GET    | `/profile`                               | Profile edit                             |
| PATCH  | `/profile`                               | Update profile                           |
| DELETE | `/profile`                               | Delete account                           |
| GET    | `/subscriptions/checkout/{plan}`         | Checkout                                 |
| POST   | `/subscriptions/{plan}`                  | Subscribe (free subscribes immediately)  |
| POST   | `/subscriptions/{plan}/payment`          | Simulated payment                        |
| DELETE | `/subscriptions`                         | Cancel active subscription               |

### Admin (`role:admin`)

- `GET  /admin/dashboard`
- Resourceful `/admin/users` and `/admin/posts` (index/create/store/show/edit/update/destroy)

### Creator (`role:creator`)

- `GET /creator/dashboard`
- `GET /creator/posts` · `GET /creator/posts/create` · `POST /creator/posts`
- `GET /creator/posts/stats`
- `GET|PUT|DELETE /creator/posts/{post}` and `GET /creator/posts/{post}/edit`

### Subscriber (`role:subscriber`)

- `GET /subscriber/dashboard`
- `GET /subscriber/posts`
- `POST /subscriber/posts/{post}/like`
- `POST /subscriber/subscribe` · `POST /subscriber/unsubscribe`
- `POST /subscriber/comments/{post}`

### AI (auth)

- `GET  /ai/assistant` — Livewire UI
- `POST /ai/generate-text` · `POST /ai/generate-suggestions` · `POST /ai/analyze-sentiment`
- `POST /ai/summarize-content` · `POST /ai/generate-seo`
- `GET  /ai/history` · `GET /ai/usage-stats`

---

## Installation

### Prerequisites

- PHP **8.2+** (tested on 8.2.12) with extensions: `pdo_mysql` or `pdo_sqlite`, `mbstring`, `openssl`, `curl`, `fileinfo`, `intl`.
- **Composer 2.x**
- **Node.js 18+** and **npm**
- **MySQL 8** (local default `127.0.0.1:3307`) **or** SQLite

### One-shot setup

```bash
git clone <your-fork-url> saas-platform
cd saas-platform
composer setup          # installs, copies .env, generates key, migrates, npm install, npm run build
```

The `composer setup` script runs:

```text
composer install
copy .env.example .env   (if .env missing)
php artisan key:generate
php artisan migrate --force
npm install
npm run build
```

### Seed demo data

```bash
php artisan db:seed
```

---

## Environment Variables

Copy `.env.example` → `.env`, then set at minimum:

### Core

| Variable        | Example                              |
|-----------------|--------------------------------------|
| `APP_NAME`      | `SaaS Platform`                      |
| `APP_ENV`       | `local` / `production`               |
| `APP_URL`       | `http://localhost:8000`              |
| `APP_KEY`       | `php artisan key:generate`           |

### Database — MySQL (default)

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3307
DB_DATABASE=saas_platform2
DB_USERNAME=root
DB_PASSWORD=
```

### Database — SQLite (alternative)

```env
DB_CONNECTION=sqlite
DB_DATABASE=database/database.sqlite
```

### OpenAI

| Variable                             | Default                              | Role                                                |
|--------------------------------------|--------------------------------------|-----------------------------------------------------|
| `OPENAI_API_KEY`                     | —                                    | Bearer token                                        |
| `OPENAI_BASE_URL`                    | `https://api.openai.com/v1`          | API root                                            |
| `OPENAI_MODEL`                       | `gpt-4o-mini` (from `config/services.php`) | Chat model                                    |
| `OPENAI_TESTING_MODE`                | `false`                              | When `true` + `APP_ENV=local`, uses mock replies    |
| `OPENAI_RATE_LIMIT_SECONDS`          | `2`                                  | Min seconds between calls per user                  |
| `OPENAI_CACHE_RESPONSES`             | `false`                              | Cache identical successful chat responses           |
| `OPENAI_MAX_429_SLEEP_SECONDS`       | `75`                                 | Cap per-retry sleep on 429                          |
| `OPENAI_HTTP_TIMEOUT_SECONDS`        | `180`                                | Guzzle timeout                                      |
| `OPENAI_FALLBACK_429_WAIT_SECONDS`   | `25`                                 | Wait hint when 429 body has no parseable delay      |

> After editing `.env`, run `php artisan config:clear`.

---

## Running the App

### Everything at once (recommended)

```bash
composer run dev
```

This runs three processes in parallel with `concurrently`:

- `php artisan serve` — HTTP server on `http://localhost:8000`
- `php artisan queue:listen --tries=1` — queue worker
- `npm run dev` — Vite dev server (HMR for Tailwind/Flux/Alpine)

### Individually

```bash
php artisan serve
php artisan queue:listen --tries=1
npm run dev
```

### Build assets for production

```bash
npm run build
```

---

## Testing

The project uses **Pest 3** (with PHPUnit 11 under the hood). Tests live under `tests/Feature` and `tests/Unit`.

```bash
php artisan test --compact
php artisan test --compact --filter=AIAssistantLivewireTest
composer test                 # lint:check + full suite
composer lint                 # Pint --parallel (auto-fix)
composer lint:check           # Pint --test
```

Included suites:

- `tests/Feature/AIAssistantLivewireTest.php`
- `tests/Feature/AIControllerTest.php`
- `tests/Feature/Admin/AdminAccessTest.php`
- `tests/Feature/Feature/UserManagementTest.php`
- `tests/Feature/SubscriptionFlowTest.php`
- `tests/Unit/AIServiceBasicTest.php`
- `tests/Unit/AIServiceTest.php`

Additional manual guides: `AI_TESTING_GUIDE.md`, `MANUAL_TESTING_STEPS.md`, `QUICK_TEST_GUIDE.md`.

---

## Project Structure

```
app/
├── Http/
│   ├── Controllers/
│   │   ├── Admin/            # DashboardController, UserController, PostController
│   │   ├── Auth/             # Breeze/Fortify controllers
│   │   ├── Creator/          # PostController (CRUD + stats)
│   │   ├── Subscriber/       # PostController, CommentController, LikeController, SubscriptionController
│   │   ├── AIController.php
│   │   ├── ProfileController.php
│   │   └── SubscriptionController.php
│   ├── Middleware/
│   │   └── RoleMiddleware.php          # alias: role
│   └── Requests/
│       └── Admin/            # StoreUserRequest, UpdateUserRequest
├── Livewire/
│   └── AIAssistant.php
├── Models/                   # User, Post, Comment, Plan, Subscription, AIRequest, AIGeneratedContent
├── Notifications/            # UserCreated, CommentNotification
├── Policies/                 # PostPolicy, UserPolicy, CommentPolicy
├── Providers/                # AppServiceProvider, AuthServiceProvider, FortifyServiceProvider
└── Services/
    └── AIService.php         # single outbound OpenAI integration

bootstrap/
├── app.php                   # middleware alias registration (role)
└── providers.php             # AppServiceProvider, AuthServiceProvider, FortifyServiceProvider

config/
├── services.php              # openai.* block
└── livewire.php

database/
├── factories/                # User/Post/Comment/AIRequest/AIGeneratedContent
├── migrations/               # see "Data Model"
└── seeders/DatabaseSeeder.php

resources/views/
├── admin/                    # dashboard + users/* + posts/*
├── creator/                  # dashboard + posts/*
├── subscriber/               # dashboard + posts/*
├── ai/assistant.blade.php
├── livewire/                 # ai-assistant variants
├── subscriptions/            # plans.blade.php, checkout.blade.php
├── errors/                   # 403, 404, 500
├── layouts/
└── welcome.blade.php

routes/
├── web.php
├── auth.php                  # Fortify/Breeze auth routes
└── console.php

tests/
├── Feature/…
└── Unit/…

scripts/
└── repair-mysql-migrations.php   # fixes MySQL 1932/1813 issues
```

---

## Troubleshooting

- **Vite manifest error** (`Unable to locate file in Vite manifest`) — run `npm run build` or `npm run dev` (or `composer run dev`).
- **MySQL `1932`/`1813` on `migrations`** — run `php scripts/repair-mysql-migrations.php`, or switch to a fresh `DB_DATABASE` name, or use SQLite.
- **Env changes not picked up** — `php artisan config:clear`.
- **OpenAI 429 `insufficient_quota`** — add a payment method / credits at `platform.openai.com/account/billing`, or set `OPENAI_TESTING_MODE=true` for local work without billing.
- **OpenAI `401 Invalid API key`** — check `OPENAI_API_KEY` in `.env` and re-run `php artisan config:clear`.
- **Role 403** — confirm `users.role` is exactly one of `admin` / `creator` / `subscriber`; the `role` middleware enforces exact match.

---

## License

This project is open-sourced software licensed under the **MIT** license.
