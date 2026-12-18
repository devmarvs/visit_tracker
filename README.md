# Website Traffic Tracker

A small website analytics application written in native PHP, MySQL and vanilla JavaScript. It collects page-load events from configured websites and reports unique visits per page over a selected date range. No PHP framework, Composer packages, frontend build step or external analytics service is required.

## Features

- Embeddable JavaScript tracker with a copyable installation snippet.
- Unique visitors per website, unique visits per page and total page views.
- Website selection and inclusive UTC date filters.
- Cross-origin tracking with an explicit website allowlist and event deduplication.
- Persistent MySQL storage, demo pages and automated tests.

## Screenshots

### Analytics dashboard
![Analytics dashboard](analytics.png)

### Tracking code
![Tracking code dialog](trackingcode.png)

## Technology stack

| Component | Technology |
| --- | --- |
| Backend | Native PHP 8.6, PDO |
| Application server | FrankenPHP 1.14.1 (classic mode), Caddy |
| Database | MySQL 26.10.0.1 |
| Frontend | HTML, CSS and vanilla JavaScript |
| Infrastructure | Docker Compose |

The PHP image uses `dunglas/frankenphp:1.14.1-php8.6`; the PHP patch version may change as the image tag is updated. See the [FrankenPHP Docker documentation](https://frankenphp.dev/docs/docker/).

## Requirements

- Docker Desktop (macOS/Windows) or Docker Engine (Linux), with Docker Compose v2.20 or newer.
- An available local port 8080 for the dashboard and 8081 for the sample website (configurable).
- A modern browser. Node.js 20+ is optional, only for the JavaScript unit tests.

## Quick start

Clone the repository (GitHub access is required):

```sh
git clone https://github.com/devmarvs/visit_tracker.git
cd visit_tracker
```

Start Docker, then run:

```sh
./start.sh
```

If the script is not executable, use `sh start.sh` instead. For a ZIP distribution, extract the archive and run the same command from the directory containing `compose.yaml`. The script creates `.env` from `.env.example` **only if `.env` does not already exist**, builds the FrankenPHP image and starts both services, waiting for MySQL readiness and the web health check. No local PHP, MySQL or Node installation is needed for the application.

Equivalent manual commands for a POSIX shell:

```sh
# First run only; do not overwrite an existing .env.
[ -f .env ] || cp .env.example .env
docker compose up --build -d --wait
```

On Windows PowerShell, the equivalent commands are:

```powershell
if (-not (Test-Path .env)) { Copy-Item .env.example .env }
docker compose up --build -d --wait
```

## Usage

Open the dashboard, select a website and date range, and click **Apply filters**. Visit the sample pages to generate traffic, then refresh the dashboard.

| URL | Purpose |
| --- | --- |
| http://localhost:8080/ | Analytics dashboard |
| http://localhost:8081/demo/ | Demo website – Home |
| http://localhost:8081/demo/products.php | Demo website – Products |
| http://localhost:8081/demo/about.php | Demo website – About |

Use `localhost`, not `127.0.0.1`, in the browser unless you also configure that origin. The demo and tracker use different ports to exercise real cross-origin tracking. Both ports reach the same web service; the sample pages stand in for an external client website.

## Data persistence

```sh
docker compose ps                 # inspect running services
docker compose logs -f web db     # inspect logs (Ctrl+C to stop following)
docker compose stop               # stop without removing anything
./start.sh                        # start again, retaining visits
docker compose down               # remove containers/network, retain visits
./start.sh                        # recreate containers, still retain visits
```

The MySQL data directory `/var/lib/mysql` is mounted to a **named Docker volume** (`traffic-tracker_mysql_data`). The project name is fixed in `compose.yaml`. The database is initialized automatically only when the volume is empty, and `schema.sql` does not contain any drop/truncate statements. `start.sh` never removes volumes or reinitializes the database. PHP and MySQL run as two services in one Compose application instead of combining two independent server processes in one container. The database is not published to the host.

**Do not run `docker compose down -v`, delete the named volume, use `docker volume prune` on an unused volume, or reset Docker Desktop if you want to retain the data.** Data persistence is not a replacement for backups.

For a database backup, while the services are running:

```sh
docker compose exec -T db sh -c 'exec mysqldump --no-tablespaces --single-transaction -u"$MYSQL_USER" -p"$MYSQL_PASSWORD" "$MYSQL_DATABASE"' > tracker-backup.sql
```

The credentials in `.env.example` are for a local demonstration. Set your own before the first startup if needed. Changing the password variables after initial MySQL setup does not rotate existing database accounts; rotate them in MySQL first and update the application configuration. Likewise, editing `schema.sql` after the first startup does not migrate an existing database. Apply future schema migrations separately after backing up.

## Configuration

| Variable | Default | Description |
| --- | --- | --- |
| `APP_PORT` | `8080` | Dashboard/tracker host port |
| `DEMO_PORT` | `8081` | Sample website host port |
| `APP_URL` | `http://localhost:8080` | Public origin used in the generated tracking snippet |
| `TRACKING_ORIGINS` | `http://localhost:8081` | Comma-separated list of accepted website origins, including scheme and non-default port |
| `DB_PASSWORD` | `tracker-local-password` | Application database user password |
| `DB_ROOT_PASSWORD` | `root-local-password` | MySQL administrator password |
| `DASHBOARD_PASSWORD` | empty | Optional HTTP Basic authentication (username `admin`) |

If port 8080 or 8081 is occupied, edit `.env` before starting. Change `APP_URL` when changing `APP_PORT`, and the corresponding demo origin in `TRACKING_ORIGINS` when changing `DEMO_PORT`. Run `./start.sh` again to apply changes.

## Embed the tracker

Click **Get tracking code** in the dashboard. The dialog displays a short HTML snippet and a Copy code button:

```html
<script src="http://localhost:8080/tracker.js" defer></script>
```

Add that snippet before `</head>` on the pages you want to measure, after obtaining applicable consent. It runs in the context of the host website, so the visitor ID is stored in that website's own localStorage, not the analytics site's storage. No visible widget is added to the website; the tracker sends data in the background. The sample pages include this same snippet.

To try a separate local website, serve it at `http://localhost:9000`, add the snippet, and set:

```dotenv
TRACKING_ORIGINS=http://localhost:8081,http://localhost:9000
```

For example, with Python installed on the host:

```sh
mkdir -p /tmp/tracker-client
printf '%s\n' '<!doctype html><html><head><title>Test</title><script src="http://localhost:8080/tracker.js" defer></script></head><body><h1>Another website</h1></body></html>' > /tmp/tracker-client/index.html
python3 -m http.server 9000 --bind 127.0.0.1 --directory /tmp/tracker-client
```

Run `./start.sh` after changing `.env`, then open `http://localhost:9000` in your browser. Select that site in the dashboard.

For remote websites, deploy the analytics service behind a public **HTTPS** reverse proxy, change `APP_URL` to that public origin, configure the accepted client origins, and update the snippet. An HTTPS site cannot reliably load an HTTP tracker. The default local-only URLs are not reachable from other users' computers. If the client uses Content Security Policy, permit the analytics origin in its `script-src` and `connect-src` directives. Use the actual serialized browser origin (no path, default port or trailing slash). No dashboard authentication is required for the local demo; set `DASHBOARD_PASSWORD` and protect the dashboard with HTTPS before exposing it.

## How counting works

A **unique visit** means one distinct browser identifier for a given website and page during the entire selected date range. This is a deliberate interpretation of the assessment: a returning browser does not count again just because it returns on a different day. It is not a claim to identify a human being.

- One document load produces a random event ID and a page view.
- The visitor UUID stays the same across reloads and pages within the same browser origin.
- A second browser, private session, different device or cleared storage may have a different identifier.
- Different origins are isolated. Page paths are case-sensitive; query strings and fragments are not collected. Trailing slashes are not merged.
- A database uniqueness constraint on `(origin, event_id)` makes replays of the same event idempotent. Ordinary reloads generate new events.
- The server records when it received the event in UTC, not an untrusted browser timestamp. The report uses UTC calendar dates, including both selected dates. Internally the SQL range is `[start, midnight after end)`.
- Website-level uniques use their own `COUNT(DISTINCT visitor_id)`, not the sum of page-level counts. Daily unique counts are not added either.

Example: visitor A loads `/` twice and `/products` once; visitor B loads `/` once. The result is 2 site-wide visitors and 4 page views. `/` has 2 unique visits and 3 views; `/products` has 1 unique visit and 1 view.

## Architecture

```text
 Client website (any allowed origin)
   tracker.js -> localStorage visitor UUID + page path + new event UUID
       |
       | POST /api/track.php (cross-origin JSON)
       v
 PHP endpoint -> Origin / Visit validation -> VisitRepository
       |                                       |
       | 204 No Content                        | PDO prepared SQL
                                               v
                                            MySQL
                                               |
 GET /?site=...&from=...&to=...                | aggregate by page
   DateRange -> VisitRepository <---------------+
       |
       v
 Server-rendered HTML dashboard
```

FrankenPHP is a PHP application server built on Caddy. `docker/Caddyfile` serves only `/app/public` on internal HTTP port 80, executes PHP scripts using `php_server`, and serves the JavaScript and CSS assets directly. It runs in **classic mode**, not worker mode: each PHP request executes the relevant script with the usual PHP request lifecycle, so no worker loop or persistent application state is required. HTTPS is intentionally not enabled for this local two-port demo; terminate TLS at a public reverse proxy if deploying remotely. Caddy's default `php_server` routing falls back to `index.php` for unmatched paths.

PHP value objects validate input, the repository handles persistence and reporting, and HTTP entrypoints handle requests and rendering. The frontend uses native browser APIs for the tracking-code dialog and clipboard.

### Project structure

```text
visit_tracker/
├── Dockerfile                  FrankenPHP image with PHP 8.6
├── compose.yaml                Web, MySQL, persistent storage, readiness check
├── start.sh                    Non-destructive startup
├── .env.example                Local configuration defaults
├── docker/                     Caddyfile and PHP configuration
├── database/schema.sql         MySQL table and indexes
├── src/
│   ├── bootstrap.php           Named autoloader and UTC timezone
│   ├── Config.php              Configuration parsing
│   ├── Database.php            PDO connection factory
│   ├── Origin.php              Origin validation/allowlist
│   ├── Visit.php               Validated immutable event
│   ├── DateRange.php           Validated immutable date range
│   ├── VisitRepository.php     Insert and aggregate SQL
│   ├── Http.php                HTTP helpers and output escaping
│   └── demo.php                Shared demo template
├── public/                     Only the Caddy document root is public
│   ├── index.php               Analytics dashboard and report controller
│   ├── tracker.js              Embeddable client-side tracker
│   ├── api/track.php           Event ingestion endpoint
│   ├── assets/                 CSS and dashboard behavior
│   └── demo/                   Three sample pages
└── tests/                      PHP unit, MySQL integration and JS unit tests
```

## HTTP interface

`POST /api/track.php`

Required headers: `Origin` (configured website) and `Content-Type: application/json`. The script sends these from the browser; it does not invent an origin supplied by the page. Example body:

```json
{
  "page": "/products",
  "visitor_id": "a0a00000-0000-4000-8000-000000000001",
  "event_id": "b0b00000-0000-4000-8000-000000000001"
}
```

| Status | Meaning |
| --- | --- |
| 204 | Valid event accepted, already recorded, or permitted CORS preflight |
| 400 | Invalid JSON, missing fields, invalid UUID or invalid path |
| 403 | Origin missing or not configured |
| 405 | Unsupported HTTP method |
| 413 | Body larger than 4 KiB |
| 415 | Unsupported content type |
| 503 | Database/service unavailable |

`GET /?site=http%3A%2F%2Flocalhost%3A8081&from=2026-12-14&to=2026-12-16` renders a site report. Filters default to the first configured site and the last seven UTC dates. A range can cover at most 366 days. The report shows a website-wide summary and a per-page breakdown, read inside a consistent transaction.

## Database design

The single `visits` table is sufficient because the allowed website origins are configured rather than registered through a site-management system.

| Field | Role |
| --- | --- |
| `id` | Primary key, auto-increment |
| `origin` | Website origin (scheme, host, non-default port) |
| `page_path` | URL path only |
| `visitor_id` | Random browser UUID v4 |
| `event_id` | Random event UUID v4 |
| `visited_at` | Server UTC timestamp, microsecond precision |

`UNIQUE(origin, event_id)` deduplicates events, while `INDEX(origin, visited_at)` supports site/time range scans. The query groups the filtered rows by `page_path` and counts distinct IDs. A binary collation avoids treating `/Products` and `/products` as the same page. This design favors correctness and simplicity over premature pre-aggregation; for high-volume analytics, benchmark exact distinct queries and consider partitioning or specialized storage.

## Test the application

### Automated tests

Run PHP unit tests (no database required):

```sh
docker compose exec -T web php tests/unit.php
```

Run the MySQL integration checks (requires the healthy running database):

```sh
docker compose exec -T web php tests/integration.php
```

The integration suite creates isolated synthetic origins, checks real inserts, repeat visits, unique counting across days and pages, origin isolation, inclusive/exclusive date boundaries, empty reports and duplicate events, then rolls back the transaction. It does not erase existing data. MySQL may consume auto-increment IDs even when a test rolls back.

Optionally, on a machine with Node.js 20+:

```sh
node --test tests/*.test.cjs
```

The PHP unit suite uses explicit assertions (not PHP's configurable `assert()`) and exits nonzero on failure. The JavaScript suite uses Node's built-in test runner and a simulated browser environment. It checks ID persistence, separate visitor storage, payload privacy, duplicate script loads, blocked storage, UUID fallback, and the dashboard dialog and clipboard fallback.

### Manual end-to-end checklist

Use a new volume for a clean baseline, or compare the change from your current counts. **Do not remove an existing volume just to run these checks.**

1. Open the dashboard and select the demo website. Use the default last-seven-days filter. On a fresh database the report is empty.
2. In a normal browser window, visit `http://localhost:8081/demo/` and wait for the POST request to return 204 (see DevTools → Network → `track.php`). Reload once and wait again.
3. Click Products and wait for its tracking request to finish. Refresh the dashboard in another tab. The expected counts from this activity are:

   | Page | Unique visits | Page views |
   | --- | ---: | ---: |
   | `/demo/` | 1 | 2 |
   | `/demo/products.php` | 1 | 1 |
   | Website total | 1 | 3 |

4. Open a private/incognito window and visit the Home page again. Website totals increase to 2 unique visitors and 4 views, while Home becomes 2 unique visits and 3 views.
5. Choose a past date range excluding today's UTC date. The new visits should disappear. Choose a range including today and confirm they return.
6. Click Get tracking code, then Copy code. Paste into a text editor and verify the snippet contains the configured `APP_URL`.
7. Check persistence: record the dashboard numbers, run `docker compose down`, run `./start.sh` and reload the dashboard (not the demo pages). The recorded numbers should be unchanged.
8. Check that the ingestion endpoint rejects an unknown origin:

   ```sh
   curl -i -X OPTIONS http://localhost:8080/api/track.php -H 'Origin: https://unconfigured.example'
   ```

   Expected: HTTP 403. The allowed origin preflight should return HTTP 204 and `Access-Control-Allow-Origin: http://localhost:8081`:

   ```sh
   curl -i -X OPTIONS http://localhost:8080/api/track.php -H 'Origin: http://localhost:8081' -H 'Access-Control-Request-Method: POST' -H 'Access-Control-Request-Headers: content-type'
   ```

## Troubleshooting

- `docker: command not found`: install Docker Desktop or Docker Engine with Compose.
- Web service unhealthy: inspect `docker compose logs web` and run `docker compose exec -T web frankenphp validate --config /etc/frankenphp/Caddyfile --adapter caddyfile` to check the Caddy configuration.
- Port already allocated: change ports and related URLs in `.env`.
- MySQL reports unhealthy: inspect `docker compose logs db`; check disk space, initial credentials and volume state. Do not delete the database as a first step.
- No visits: check the browser's DevTools Network tab for a `track.php` request. A 403 indicates an origin mismatch, 400 an invalid payload, and 503 a server or database issue. Verify localStorage is permitted and the tracker URL is reachable. Blockers, content policies and storage restrictions can suppress analytics.
- Unexpected dates: the dashboard uses UTC, not the browser timezone.
- Existing data missing after a restart: verify the same Compose project and named volume are in use with `docker volume ls` and `docker compose ps`.

## Security, privacy and limitations

The default configuration is intended for local use, not a fully hardened public analytics service. It uses parameterized SQL, explicit origin allowlisting and CORS, bounded inputs, output escaping, a dashboard CSP, optional dashboard password, local-only port binding, and no raw IP, user agent, query string or referrer fields in the analytics table. Caddy access logs can still contain connection IP addresses and request URLs; configure log retention and redaction before public deployment.

An Origin header is not authentication against non-browser clients and can be spoofed. Apply rate limits and abuse monitoring at the public reverse proxy. Keep secrets out of the repository, use HTTPS and protect dashboard access. Page paths can still contain personal information; avoid tracking sensitive routes or normalize them at the client. A pseudonymous visitor identifier is not necessarily anonymous under privacy law. Obtain any required consent before loading the tracker, implement appropriate retention/deletion policies and honor applicable privacy requirements. The demonstration does not attempt to provide a consent-management platform.

## Limitations and trade-offs

- The tracker records document loads, not SPA route changes. It does not filter bots or guarantee delivery if requests are blocked or lost.
- The application does not implement retries, queues, session analytics, user accounts or live updates. Reports refresh on demand.
- FrankenPHP runs in classic mode to keep request state isolated without a worker lifecycle.
- MySQL stores individual events and computes exact distinct counts at query time. For larger workloads, benchmark these queries before introducing more complex storage or aggregation.
- For a long-term deployment, consider a supported MySQL LTS release before initializing the database. An in-place downgrade of an existing database is not supported.

## Verification

The application has been run locally with Docker. The following automated checks have also passed for this source snapshot:

| Check | Result |
| --- | --- |
| PHP syntax validation | 16/16 files |
| PHP unit tests (PHP 8.4.24 CLI) | 14/14 passed |
| JavaScript unit tests (Node.js 22.16.0) | 10/10 passed |
| Compose YAML parsing and persistent volume configuration | Passed |

MySQL integration, real-browser tracking and clipboard behavior, date filtering, and database persistence after container recreation can be verified using the test commands and manual checklist above. The full end-to-end results have not been independently recorded here.
