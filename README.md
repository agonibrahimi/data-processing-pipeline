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

## Testing with Postman

Import `docs/DataProcessingPipeline.postman_collection.json` into Postman. Run any **Authenticate** request first — the token is stored automatically and used by every other request. The collection covers all endpoints, search examples, the five demo pipeline runs, and permission-denial demos.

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
| GET | `/api/pipeline/all` | ✔ | List visible pipelines (incl. nodes), with optional search criteria |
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

### Searching pipelines

`GET /api/pipeline/all` accepts optional criteria — each narrows the result, and they combine freely (logical AND):

| Parameter | Example | Meaning |
|---|---|---|
| `name` | `?name=salary` | name contains the text |
| `node_type` | `?node_type=sort` | pipeline has at least one node of this type |
| `field` + `value` | `?field=on_error&value=skip` | attribute search; `name`/`description` match partially, `on_error` exactly |

| `per_page` | `?per_page=10&page=2` | opt-in pagination (1–100); without it the full list is returned |

Combined: `GET /api/pipeline/all?name=users&node_type=export&field=on_error&value=halt`

Search only covers pipelines the caller is allowed to see.

### Roles & permissions

Access to pipelines is data-driven — users have roles (`Admin` / `Editor` / `Basic` are seeded, any can be created), and each pipeline carries access rules per role:

- `read` — view the pipeline; `write` — modify/delete it (**write implies read**); `execute` — run it
- `"role": null` in a rule means **all roles**
- the **owner** always has full access; everyone else needs a matching rule (403 otherwise)
- `GET /api/pipeline/all` only returns pipelines the caller can at least read

Rules are set on create/update:

```json
{
  "name": "Shared pipeline",
  "nodes": [ ... ],
  "permissions": [
    { "role": "Editor", "access": "write" },
    { "role": "Editor", "access": "execute" },
    { "role": null,     "access": "read" }
  ]
}
```

Demo users to try in Postman (all with password `password`): `testuser` (Admin), `editor` (Editor + Basic), `basic` (Basic). For example: pipeline 1 is readable by every role but only `testuser` (owner) and Editors may run it; pipeline 5 is private to its owner; `basic` can run nothing.

### Seeded demo pipelines

The seeder creates five runnable pipelines covering every source, destination and error policy:

| ID | Name | Owner | Demonstrates | Access rules |
|---|---|---|---|---|
| 1 | Adult users by age | testuser | file import → transform → filter → sort → file export | read: **all roles**, execute: Editor |
| 2 | Database users report | testuser | **database import** (users table) → transform → sort → file export | read: Basic |
| 3 | Public API users | editor | **HTTP API import** (jsonplaceholder.typicode.com — needs internet) | read: **all roles** |
| 4 | Salary raise | editor | number transforms (multiply + round) → **database export** (`demo_processed_salaries` table) | write + execute: Admin |
| 5 | Skip policy demo | testuser | a deliberately faulty node under `on_error: skip` — run succeeds, node bypassed (see `trace`) | none — owner only |

Which gives each demo user this view (owners always have full access):

| Logged in as | Sees in `/api/pipeline/all` | May run |
|---|---|---|
| `testuser` (Admin) | 1, 2, 3, 4, 5 | 1, 2, 5 (owner) + 4 (Admin execute) |
| `editor` (Editor + Basic) | 1, 2, 3, 4 | 3, 4 (owner) + 1 (Editor execute) |
| `basic` (Basic) | 1, 2, 3 | none (403) |

After authenticating, try `POST /api/pipelines/run/1` (or 2–5). After running #4, check the `demo_processed_salaries` table.

## Architecture

Standard Laravel at the edges, a pure-PHP engine at the core:

- **`app/Pipeline/`** — the execution engine, framework-agnostic and fully unit-tested. Node types implement one contract (`NodeHandler`); a registry maps type → handler, so **adding a node type is one class plus one registry line**. Import sources (file / database / HTTP) and export destinations (file / database) are adapters behind `DataSource` / `DataDestination` contracts. `PipelineExecutor` runs nodes sequentially and applies the pipeline's error policy (`halt` / `skip`), producing the per-node trace shown in run responses.
- **`app/Services/`** — use-case layer: `PipelineService` (CRUD with transactions), `PipelineRunner` (DB models → engine), `PipelineSearch/` (composable search filters — one class per criterion).
- **`app/Http/`** — thin controllers, form-request validation, API resources for consistent JSON.
- **`app/Policies/PipelinePolicy.php`** — data-driven authorization evaluated from `pipeline_permissions` (owner always allowed; write implies read; NULL role = all roles).
- **Tests** — unit tests cover every engine operation and failure mode without booting the framework; feature tests cover every endpoint including the full permission matrix.

