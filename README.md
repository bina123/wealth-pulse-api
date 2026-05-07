# WealthPulse API

> Laravel 12 backend for the WealthPulse real-time portfolio dashboard.
> Powers REST endpoints + Reverb WebSocket broadcasting.

**Companion project:** [wealth-pulse-ui](../wealth-pulse-ui) — Vue 3 frontend

---

## What this is

A REST + WebSocket API for a personal wealth management dashboard. Users
authenticate, view their portfolio holdings with computed P&L and asset
allocation, and receive live price updates pushed over WebSockets.

Built as an interview demo to showcase real-time fintech-grade backend
work in Laravel.

## Tech stack

| Layer | Tech | Why |
|---|---|---|
| Framework | Laravel 12 | Most productive PHP stack; first-party Reverb |
| Auth | Sanctum (Bearer tokens) | Stateless, scales across services |
| Database | Mysql | Zero-config; production target is PostgreSQL |
| ORM | Eloquent | Standard; type-safe with PHP 8.2 attributes |
| WebSockets | Laravel Reverb | First-party, Pusher-protocol compatible |
| Validation | Form Requests | Layered validation off the controller |
| Testing | Pest / PHPUnit | Standard Laravel test stack |

## Endpoints

### Public

| Method | Path | Purpose |
|---|---|---|
| POST | `/api/login` | Authenticate, returns Bearer token |

### Protected (Sanctum auth required)

| Method | Path | Purpose |
|---|---|---|
| GET | `/api/me` | Current authenticated user |
| POST | `/api/logout` | Revoke current token |
| GET | `/api/portfolio` | Full portfolio: summary + holdings + allocation |
| GET | `/api/portfolio/performance?hours=N` | Historical portfolio value over N hours |

### WebSocket

| Channel | Event | Purpose |
|---|---|---|
| `prices` (public) | `.price.updated` | Broadcast on every price tick |

## Architecture

```
┌─────────────────┐
│   Vue Client    │
│  (port 5173)    │
└────────┬────────┘
         │  HTTP (REST)
         │  WebSocket (Reverb)
         │
    ┌────▼─────────────────────────┐
    │     Laravel App (8000)       │
    │  ┌────────────┐  ┌────────┐  │
    │  │ Controllers│  │ Events │  │
    │  └─────┬──────┘  └───┬────┘  │
    │        │             │       │
    │  ┌─────▼─────────────▼─────┐ │
    │  │       Eloquent ORM      │ │
    │  └─────┬───────────────────┘ │
    └────────┼─────────────────────┘
             │
       ┌─────▼─────┐         ┌─────────────┐
       │  Mysql    │         │  Reverb WS  │
       └───────────┘         │  (port 8080)│
                             └─────────────┘
```

The price simulator is an Artisan command running as a long-lived
process. It generates random-walk price ticks every ~1.5 seconds,
updates the `assets` table, persists each tick to the `prices` table
(used for the performance chart), and broadcasts a `PriceUpdated` event
through Reverb.

## Data model

```
users
└── holdings ──▶ assets ──▶ prices (history)
```

- **users** — Laravel auth user with Sanctum tokens
- **assets** — Tradeable assets (RELIANCE, TCS, etc.) with current_price
- **holdings** — User's owned positions with quantity + avg_cost
- **prices** — Time-series price history; ~1 row per tick

P&L and current value are **computed**, not stored:

- `current_value = quantity × asset.current_price`
- `unrealized_pnl = current_value − (quantity × avg_cost)`

This keeps the data model simple — only static facts are stored, dynamic
values are derived per request.

## Setup

### Requirements

- PHP 8.2+
- Composer 2
- Node.js 20+ (for Reverb deps)
- SQLite (default — no setup needed)

### Install

```bash
git clone <repo>
cd wealth-pulse-api

composer install
cp .env.example .env
php artisan key:generate

php artisan migrate --seed
```

This creates a demo user and seeds 8 realistic Indian portfolio holdings.

### Run

You'll need **four terminals**:

```bash
# Terminal 1 — Laravel API
php artisan serve

# Terminal 2 — Reverb WebSocket server
php artisan reverb:start --debug

# Terminal 3 — Price simulator
php artisan prices:simulate

# Terminal 4 — for testing / curl / tinker
```

Demo credentials (created by seeder):

- Email: `demo@wealthpulse.test`
- Password: `password`

### Test

```bash
# Login → get token
curl -X POST http://localhost:8000/api/login \
  -H "Content-Type: application/json" \
  -d '{"email":"demo@wealthpulse.test","password":"password"}'

# Fetch portfolio
TOKEN="<paste-token-here>"
curl http://localhost:8000/api/portfolio \
  -H "Authorization: Bearer $TOKEN"

# Trigger a test broadcast (debug only)
curl http://localhost:8000/api/test-broadcast
```

## Design decisions

### Why ShouldBroadcastNow instead of ShouldBroadcast?

`ShouldBroadcast` queues the event and requires a queue worker. For a
demo with ~1 broadcast per second, the queue indirection adds operational
complexity without benefit. `ShouldBroadcastNow` skips the queue and
broadcasts synchronously.

In production with thousands of broadcasts/second, you'd want
`ShouldBroadcast` + Redis-backed queue + workers per Reverb's scaling
guide.

### Why public channels?

Demo simplicity. In production, every channel would be private:

- `prices.{userId}` — only that user's holdings broadcast
- Channel auth via Sanctum on `routes/channels.php`

This prevents one user from seeing another's portfolio activity.

### Random-walk price simulation

Each tick picks 1-3 random assets and applies a small random delta
(±0.5% by default). Volatility is configurable:

```bash
php artisan prices:simulate --volatility=0.05  # 5% per tick — dramatic
php artisan prices:simulate --interval=0.5     # twice per second
```

In production this would be replaced by a real market data feed
(Bloomberg API, NSE/BSE feed, or third-party aggregator).

## What I'd add for production

- **Private WebSocket channels** with Sanctum auth
- **Real market data feed** instead of random walk
- **Redis-backed queue** for broadcasting at scale
- **Horizontal Reverb scaling** with Redis pub/sub
- **Rate limiting** on auth endpoints (Laravel's `throttle` middleware)
- **Idempotency keys** on any state-changing endpoints (when buy/sell exists)
- **Audit log** of every position change (regulatory requirement)
- **Per-user encryption** for sensitive fields (PII)
- **Monitoring** with Laravel Pulse + Reverb Pulse recorders
- **Healthchecks** at `/health` (liveness) and `/ready` (DB + Reverb reachable)
- **Real test coverage** — the demo skipped tests for time, production needs them

## Project structure

```
wealth-pulse-api/
├── app/
│   ├── Console/Commands/
│   │   └── SimulatePrices.php     # Long-running price tick generator
│   ├── Events/
│   │   └── PriceUpdated.php       # Reverb broadcast event
│   ├── Http/Controllers/Api/
│   │   ├── AuthController.php
│   │   └── PortfolioController.php
│   └── Models/
│       ├── User.php
│       ├── Asset.php
│       ├── Holding.php
│       └── Price.php
├── database/
│   ├── migrations/                # Schema
│   ├── seeders/
│   │   └── PortfolioSeeder.php    # Realistic Indian portfolio
│   └── database.sqlite
├── routes/
│   ├── api.php                    # REST endpoints
│   └── channels.php               # WebSocket channel auth
└── config/
    ├── reverb.php                 # WebSocket server config
    └── broadcasting.php
```

---

Built by Bina Pithadiya for the Senior Backend Engineer interview demo.