# ⚡ FlowForge

A real-time multi-tenant workflow orchestration engine. Define, execute, monitor, and collaborate on automated workflows — self-hosted and developer-friendly.

> Inspired by Zapier's workflow simplicity and GitHub Actions' execution model.

---

## 🚀 Quick Start

### Prerequisites
- PHP 8.4+
- Composer
- Node.js 20+
- PostgreSQL 16+
- Docker & Docker Compose (optional)

### Local Setup

```bash
# Clone the repository
git clone https://github.com/Aizarrahima/flowforge.git
cd flowforge

# Install dependencies
composer install
npm install

# Setup environment
cp .env.example .env
php artisan key:generate
php artisan jwt:secret

# Configure database in .env
# DB_CONNECTION=pgsql
# DB_HOST=127.0.0.1
# DB_PORT=5432
# DB_DATABASE=flowforge
# DB_USERNAME=your_username
# DB_PASSWORD=your_password

# Run migrations
php artisan migrate

# Start development servers (open 2 terminals)
php artisan serve
npm run dev
```

Visit `http://localhost:8000`

---

### Docker Setup

```bash
# Copy and configure environment
cp .env.example .env

# Add your JWT secret to .env
# JWT_SECRET=your-secret-here

# Start all services
docker-compose up --build
```

Visit `http://localhost:8080`

---

## 🏗️ Architecture Overview

```
┌─────────────────────────────────────────────────────┐
│                    FlowForge                        │
├─────────────────┬───────────────────────────────────┤
│   Frontend      │   Backend                         │
│   Vue 3         │   Laravel 11                      │
│   Inertia.js    │   ├── REST API (JWT Auth)         │
│   Pinia         │   ├── DAG Engine                  │
│   Tailwind CSS  │   │   ├── DagValidator            │
│                 │   │   ├── DagSorter (Kahn's)      │
│                 │   │   └── DagExecutor             │
│                 │   ├── SSE Real-time Stream        │
│                 │   └── AI Workflow Generator       │
├─────────────────┴───────────────────────────────────┤
│                  PostgreSQL                         │
│   tenants → users → workflows → versions            │
│                               → runs → logs         │
└─────────────────────────────────────────────────────┘
```

---

## 📡 API Reference

### Authentication
| Method | Endpoint | Description |
|--------|----------|-------------|
| POST | `/api/auth/register` | Register new tenant + admin user |
| POST | `/api/auth/login` | Login, returns JWT token |
| POST | `/api/auth/logout` | Logout |
| GET | `/api/auth/me` | Get current user |
| POST | `/api/auth/refresh` | Refresh JWT token |

### Workflows
| Method | Endpoint | Description | Role |
|--------|----------|-------------|------|
| GET | `/api/workflows` | List workflows (paginated) | All |
| POST | `/api/workflows` | Create workflow | Admin, Editor |
| GET | `/api/workflows/{id}` | Get workflow detail | All |
| PUT | `/api/workflows/{id}` | Update workflow (new version) | Admin, Editor |
| DELETE | `/api/workflows/{id}` | Delete workflow | Admin, Editor |
| POST | `/api/workflows/{id}/rollback` | Rollback to previous version | Admin, Editor |
| POST | `/api/workflows/{id}/trigger` | Trigger workflow execution | Admin, Editor |

### Runs
| Method | Endpoint | Description |
|--------|----------|-------------|
| GET | `/api/workflows/{id}/runs` | List run history |
| GET | `/api/workflows/{id}/runs/{runId}` | Get run detail + logs |

### AI
| Method | Endpoint | Description |
|--------|----------|-------------|
| POST | `/api/ai/generate-workflow` | Generate DAG from natural language |

### Real-time
| Method | Endpoint | Description |
|--------|----------|-------------|
| GET | `/api/stream/runs?token=` | SSE stream for live run updates |
| GET | `/api/stream/runs/{id}?token=` | SSE stream for specific run |

---

## 🔄 Workflow Definition Format

```json
{
  "steps": [
    {
      "id": "check-inventory",
      "type": "http",
      "depends_on": [],
      "config": {
        "method": "GET",
        "url": "https://api.example.com/inventory"
      }
    },
    {
      "id": "send-email",
      "type": "http",
      "depends_on": ["check-inventory"],
      "config": {
        "method": "POST",
        "url": "https://api.example.com/email"
      }
    },
    {
      "id": "wait-before-notify",
      "type": "delay",
      "depends_on": ["send-email"],
      "config": {
        "seconds": 5
      }
    },
    {
      "id": "check-result",
      "type": "condition",
      "depends_on": ["send-email"],
      "config": {
        "expression": "true",
        "on_true": "notify-success",
        "on_false": "notify-failure"
      }
    }
  ]
}
```

### Step Types
| Type | Config Fields | Description |
|------|--------------|-------------|
| `http` | `method`, `url` | HTTP request to external service |
| `script` | `command` | Execute a shell command |
| `delay` | `seconds` | Wait before next step |
| `condition` | `expression`, `on_true`, `on_false` | Conditional branch based on expression |

---

## 🧠 DAG Engine

The core of FlowForge is the DAG (Directed Acyclic Graph) execution engine.

### How it works

1. **Validate** — `DagValidator` checks for duplicate IDs, unknown dependencies, circular dependencies using DFS, and validates conditional step config
2. **Sort** — `DagSorter` uses Kahn's Algorithm to determine execution order and group parallel steps
3. **Execute** — `DagExecutor` runs each group, parallelizing where possible, with exponential backoff retry

### Execution Example

```
Input DAG:          Parallel Groups:        Execution Order:
A → B → D           Group 1: [A]            1. Run A
A → C → D           Group 2: [B, C]         2. Run B & C simultaneously
                    Group 3: [D]            3. Run D after both finish
```

### Conditional Branch Example

```
[check-payment] (condition: expression = "true")
       │
  ┌────┴────┐
  │         │
on_true  on_false
  │         │
[success] [failed]  ← only one branch executes, the other is skipped
```

Supported expressions:
- Direct boolean: `true`, `false`
- Comparisons: `value == expected`, `value != expected`, `value > expected`, etc.

### Retry Logic
- Configurable max retries (default: 3)
- Exponential backoff: 2s → 4s → 8s
- Global workflow timeout (default: 300s)

---

## 🔐 Security

- **JWT Authentication** — stateless auth for all API endpoints
- **Multi-tenant isolation** — all queries scoped to `tenant_id`
- **RBAC** — three roles: Admin, Editor, Viewer
- **Rate limiting** — 60 req/min (API), 10 req/min (triggers), 5 req/min (auth)
- **Input validation** — all inputs validated and sanitized
- **Soft deletes** — workflows are soft-deleted, not permanently removed

### Role Permissions

| Feature | Admin | Editor | Viewer |
|---------|-------|--------|--------|
| View workflows | ✅ | ✅ | ✅ |
| Create workflow | ✅ | ✅ | ❌ |
| Edit workflow | ✅ | ✅ | ❌ |
| Delete workflow | ✅ | ✅ | ❌ |
| Trigger workflow | ✅ | ✅ | ❌ |
| View run history | ✅ | ✅ | ✅ |

---

## 🤖 AI Feature

FlowForge includes a natural language workflow generator powered by Claude (Anthropic).

### How it works
1. User describes workflow in plain English
2. Description is sent to Claude API with a structured prompt
3. Claude returns a valid JSON DAG definition
4. DAG is validated before returning to user
5. User can apply the generated workflow directly

### Prompt Engineering
- Prompt constrains output to strict JSON format only
- Rules prevent circular dependencies and invalid step types
- Response parser handles edge cases (markdown backticks, extra text)
- DAG validator acts as a safety net for malformed LLM output

### Token Limit Handling
- Max description length: 1000 characters
- Max output tokens: 1024
- Max steps: 6 (prevents overly complex outputs)

---

## ⚡ Real-time Monitoring

FlowForge uses **Server-Sent Events (SSE)** for real-time workflow monitoring.

### Why SSE over WebSocket?
- Workflow monitoring is **one-directional** (server → client only)
- SSE is simpler to implement — no protocol upgrade needed
- Native browser auto-reconnect on connection loss
- No additional packages required in Laravel
- WebSocket would be overkill for this use case

### When to use WebSocket instead
- Collaborative workflow editing (multiple users)
- Live chat between team members
- Presence indicators

---

## 🗄️ Database Schema

```
tenants
├── id (uuid)
├── name, slug, plan
└── is_active

users
├── id (uuid)
├── tenant_id → tenants
├── role (admin|editor|viewer)
└── name, email, password

workflows
├── id (uuid)
├── tenant_id → tenants
├── created_by → users
├── trigger_type (manual|schedule|webhook)
├── current_version
└── soft_deletes

workflow_versions
├── id (uuid)
├── workflow_id → workflows
├── version_number
└── definition (JSON)

workflow_runs
├── id (uuid)
├── workflow_id → workflows
├── tenant_id → tenants
├── status (pending|running|success|failed|timeout)
└── duration_ms

workflow_logs
├── id (uuid)
├── run_id → workflow_runs
├── step_id, step_type
└── status, output, error_message
```

---

## 🔍 Query Optimization

### EXPLAIN Plan Analysis

The following query fetches all workflows for a tenant with their run counts:

```sql
EXPLAIN ANALYZE
SELECT w.*, COUNT(wr.id) as run_count
FROM workflows w
LEFT JOIN workflow_runs wr ON wr.workflow_id = w.id
WHERE w.tenant_id = '...'
AND w.deleted_at IS NULL
GROUP BY w.id
ORDER BY w.created_at DESC;
```

### Result

```
Sort (cost=16.37..16.37 rows=1 width=2696) (actual time=0.152..0.153 rows=1 loops=1)
  Sort Key: w.created_at DESC
  Sort Method: quicksort Memory: 25kB
  -> GroupAggregate (cost=16.33..16.36 rows=1 width=2696) (actual time=0.123..0.124 rows=1 loops=1)
        Group Key: w.id
        -> Sort (cost=16.33..16.34 rows=2 width=2704) (actual time=0.106..0.107 rows=1 loops=1)
              Sort Key: w.id
              Sort Method: quicksort Memory: 25kB
              -> Nested Loop Left Join (cost=0.28..16.32 rows=2 width=2704) (actual time=0.072..0.074 rows=1 loops=1)
                    -> Index Scan using workflows_tenant_id_created_at_index on workflows w
                          Index Cond: (tenant_id = '...'::uuid)
                          Filter: (deleted_at IS NULL)
                    -> Index Scan using workflow_runs_workflow_id_created_at_index on workflow_runs wr
                          Index Cond: (workflow_id = w.id)
Planning Time: 2.518 ms
Execution Time: 0.262 ms
```

### Analysis

**What's working well:**
- PostgreSQL menggunakan **Index Scan** pada `workflows_tenant_id_created_at_index` — tidak ada full table scan
- Join ke `workflow_runs` juga menggunakan **Index Scan** via `workflow_runs_workflow_id_created_at_index`
- Total execution time hanya **0.262ms** — sangat cepat
- **Nested Loop Left Join** efisien karena dataset di-scope per tenant

**Indexes yang digunakan:**

```sql
-- workflows table
$table->index(['tenant_id', 'created_at']); -- filter + sort
$table->index(['tenant_id', 'status']);      -- filter by status

-- workflow_runs table
$table->index(['workflow_id', 'created_at']); -- join ke workflows
$table->index(['tenant_id', 'created_at']);   -- health panel query
$table->index(['tenant_id', 'status']);       -- filter by status
```

**Kenapa composite index `(tenant_id, created_at)`?**

Semua query di-scope per `tenant_id` (multi-tenant isolation) dan sering diurutkan by `created_at DESC`. Composite index memungkinkan PostgreSQL menggunakan satu index untuk filter DAN sort sekaligus — menghindari extra sort step yang mahal.

---

## ⚖️ Trade-offs & What I Would Improve

### Trade-offs Made

**1. Synchronous DAG Execution**
- Current: Steps execute synchronously in PHP request lifecycle
- Why: Simpler to implement for MVP, easier to debug
- Problem: Long workflows block the HTTP request
- Fix: Move execution to Laravel Queue Jobs for true async parallel execution

**2. SSE Polling over True Push**
- Current: SSE polls database every 3 seconds
- Why: Simpler than WebSocket, no extra packages needed
- Problem: Unnecessary DB queries when nothing changes
- Fix: Use Laravel Reverb (WebSocket) + database events for true push

**3. Simple Expression Evaluator for Conditions**
- Current: Condition step supports basic boolean and comparison expressions only
- Why: Security — avoid arbitrary code execution via `eval()`
- Problem: Cannot handle complex expressions or reference previous step outputs
- Fix: Implement a proper sandboxed expression engine (e.g. Symfony ExpressionLanguage)

**4. JWT + Session Dual Auth**
- Current: Session auth for web (Breeze), JWT for API
- Why: Laravel Breeze uses session by default
- Problem: Two auth systems to maintain, token stored in localStorage
- Fix: Use Laravel Sanctum SPA tokens for unified auth

**5. No User Invitation System**
- Current: Each registration creates a new tenant, no way to invite users to existing tenant
- Why: Out of scope for MVP timeframe
- Fix: Implement invite-by-email flow with role selection

### What I Would Improve With More Time

1. **True async parallel execution** — move DAG execution to Laravel Jobs + Redis Queue so long-running workflows don't block the HTTP request
2. **WebSocket real-time** — replace SSE polling with Laravel Reverb for true push-based updates without unnecessary DB queries
3. **Step output piping** — allow steps to pass their output as input to the next step, enabling dynamic data flow between steps
4. **Team management UI** — invite users to a tenant via email with role selection, instead of manual database updates
5. **Webhook triggers** — implement webhook-triggered workflows with HMAC signature verification for security

---

## 🧪 Testing

```bash
# Run all tests
php artisan test

# Run specific test suite
php artisan test --filter=Dag

# Run with coverage
php artisan test --coverage
```

### Test Coverage
- Unit tests: DAG Validator, Sorter, Executor (including conditional branch)
- Integration tests: Auth API, Workflow CRUD API, RBAC enforcement
- E2E test: Full workflow run end-to-end

---

## 📦 Tech Stack

| Layer | Technology |
|-------|-----------|
| Backend | Laravel 11, PHP 8.4 |
| Frontend | Vue 3, Inertia.js, Tailwind CSS |
| Database | PostgreSQL 16 |
| Auth | JWT (tymon/jwt-auth) |
| State | Pinia |
| Real-time | Server-Sent Events (SSE) |
| AI | Anthropic Claude API |
| Queue | Laravel Queue (Redis in production) |
| Container | Docker, Docker Compose |
| CI/CD | GitHub Actions |
