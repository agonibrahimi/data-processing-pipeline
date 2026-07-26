# Data Processing Pipeline API

RESTful Laravel API for creating, searching, and executing data processing pipelines with token authentication and role-based access control.

## Requirements

- Docker (that's it — PHP, Composer, and MySQL all run in containers via [Laravel Sail](https://laravel.com/docs/sail))

## Setup

```bash
git clone https://github.com/agonibrahimi/data-processing-pipeline.git
cd data-processing-pipeline

cp .env.example .env

# install dependencies (no local PHP needed):
docker run --rm -v "$(pwd):/app" -w /app \
  laravelsail/php84-composer:latest composer install
# (with local PHP 8.4 + Composer, plain `composer install` works too)

./vendor/bin/sail up -d
./vendor/bin/sail artisan key:generate
./vendor/bin/sail artisan migrate --seed
```

The API is now available at `http://localhost`.

> Ports 80 and 3306 must be free; override with `APP_PORT` / `FORWARD_DB_PORT` in `.env` if needed.

## Running tests

```bash
./vendor/bin/sail artisan test
```

Tests run against an in-memory SQLite database — they never touch your MySQL data.

## Demo credentials

The seeder creates a demo user:

| Field | Value |
|---|---|
| Username | `testuser` |
| Email | `test@example.com` |
| Password | `password` |

## API

All endpoints accept and return JSON.

### Authentication

```
POST /api/authenticate
```

Body — `login` accepts an email address **or** a username:

```json
{ "login": "testuser", "password": "password" }
```

Response contains a Bearer token; send it on subsequent requests:

```
Authorization: Bearer <token>
```

### Endpoints

| Method | Endpoint | Auth | Description |
|---|---|---|---|
| POST | `/api/authenticate` | — | Log in, receive an API token |
| GET | `/api/user` | ✔ | Current authenticated user |
| GET | `/api/pipeline/all` | ✔ | List all pipelines, including their nodes |
| POST | `/api/pipelines` | ✔ | Create a pipeline with ordered nodes |
| GET | `/api/pipelines/{id}` | ✔ | Show one pipeline with its nodes |
| PUT/PATCH | `/api/pipelines/{id}` | ✔ | Update a pipeline; sending `nodes` replaces the node list |
| DELETE | `/api/pipelines/{id}` | ✔ | Delete a pipeline and its nodes |
| POST | `/api/pipelines/run/{id}` | ✔ | Execute a pipeline and return the transformed data |

Example create payload — node order in the array is execution order:

```json
{
  "name": "Adults by age",
  "on_error": "halt",
  "nodes": [
    { "type": "import",    "config": { "source": "file", "path": "demo/users.json" } },
    { "type": "transform", "config": { "field": "name", "operation": "uppercase" } },
    { "type": "filter",    "config": { "field": "age", "operator": ">=", "value": 18 } },
    { "type": "sort",      "config": { "field": "age", "direction": "desc" } },
    { "type": "export",    "config": { "destination": "file", "path": "demo/output.json" } }
  ]
}
```

Node types: `import`, `transform`, `filter`, `sort`, `export`. Error policy `on_error`: `halt` (stop on a failing node) or `skip` (ignore the failing node and continue).

### Running a pipeline

`POST /api/pipelines/run/{id}` executes the nodes in order — each node's output is the next node's input — and returns the final documents plus a per-node trace:

```json
{
  "data": [ { "name": "CLEO", "age": 30 }, { "name": "ANA", "age": 22 } ],
  "trace": [
    { "position": 0, "type": "import",    "status": "ok", "documents_in": 0, "documents_out": 4 },
    { "position": 1, "type": "transform", "status": "ok", "documents_in": 4, "documents_out": 4 },
    { "position": 2, "type": "filter",    "status": "ok", "documents_in": 4, "documents_out": 3 },
    { "position": 3, "type": "sort",      "status": "ok", "documents_in": 3, "documents_out": 3 },
    { "position": 4, "type": "export",    "status": "ok", "documents_in": 3, "documents_out": 3 }
  ]
}
```

On a failing node: with `on_error: halt` the response is a `422` with a friendly message naming the node (remaining nodes show `not_run` in the trace); with `on_error: skip` the failing node is ignored and its input flows to the next node (`failed` in the trace, run still succeeds).

### Seeded demo pipelines

The seeder creates five runnable pipelines covering every source, destination and error policy:

| ID | Name | Demonstrates |
|---|---|---|
| 1 | Adult users by age | file import → transform → filter → sort → file export |
| 2 | Database users report | **database import** (users table) → transform → sort → file export |
| 3 | Public API users | **HTTP API import** (jsonplaceholder.typicode.com — needs internet) |
| 4 | Salary raise | number transforms (multiply + round) → **database export** (`demo_processed_salaries` table) |
| 5 | Skip policy demo | a deliberately faulty node under `on_error: skip` — run succeeds, node bypassed (see `trace`) |

After authenticating, try `POST /api/pipelines/run/1` (or 2–5). After running #4, check the `demo_processed_salaries` table.

*(This table grows as features are added.)*
