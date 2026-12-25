# Family Tree API

A small REST API for family trees. Authentication is stateless JWT (`tymon/jwt-auth`); there are no session, cache, job, or token tables — only `users`, `families`, and `persons`.

## Access model

| Role | Capabilities |
| --- | --- |
| `super` | Owns one or more families. Creates/edits/deletes those families, manages their admins, and CRUDs persons in them. |
| `editor` | Belongs to one family (`users.family_id`). Reads that family and CRUDs its persons. Cannot manage families or admins. |
| `reader` | Belongs to one family (`users.family_id`). Read-only access to that family, its tree, and its persons. Cannot create/update/delete anything. |

Every list query and every record action is scoped to `User::allowedFamilyIds()`. Cross-family record access returns **404** (so an admin cannot confirm another family exists); insufficient role returns **403**. Family deletion cascades persons; detaching a family sets its admins' `family_id` to `null`.

## Data encryption

Personal text fields are stored encrypted (AES-256-CBC, keyed by `DATA_ENCRYPTION_KEY`) and decrypted transparently when returned by the API. This covers user names/emails, family names/descriptions, and person names, spouse names, dates, and notes. Encrypted columns are display-only: they cannot be searched, sorted, or filtered in SQL.

Because login needs an email lookup, a one-way HMAC index (`users.email_hash`) is kept alongside the encrypted email; it cannot reveal the email itself. `gender`, `status`, IDs, and foreign keys are left unencrypted.

Back up `DATA_ENCRYPTION_KEY` securely — without it the stored personal data cannot be decrypted.

## Requirements

- PHP **8.4.29** (pinned exactly in `composer.json`)
- Composer 2
- MySQL 8
- Docker + Docker Compose (optional, recommended)

## Quick start with Docker

```bash
cp .env.example .env
# Edit .env: set DB passwords, APP_URL, CORS_ALLOWED_ORIGINS, APP_PORT.
# Generate secrets and set them in .env:
APP_KEY="base64:$(openssl rand -base64 32)"
JWT_SECRET="$(openssl rand -hex 32)"
DATA_KEY="base64:$(openssl rand -base64 32)"
DB_PASS="$(openssl rand -hex 16)"
DB_ROOT_PASS="$(openssl rand -hex 16)"
sed -i \
  -e "s|^APP_KEY=.*|APP_KEY=${APP_KEY}|" \
  -e "s|^JWT_SECRET=.*|JWT_SECRET=${JWT_SECRET}|" \
  -e "s|^DATA_ENCRYPTION_KEY=.*|DATA_ENCRYPTION_KEY=${DATA_KEY}|" \
  -e "s|^DB_PASSWORD=.*|DB_PASSWORD=${DB_PASS}|" \
  -e "s|^DB_ROOT_PASSWORD=.*|DB_ROOT_PASSWORD=${DB_ROOT_PASS}|" \
  .env

docker compose up -d --build
docker compose exec app php artisan db:seed
```

The API is now at **http://localhost:8080/api/v1** (or your `APP_PORT`).

- The app container runs Apache on host port `${APP_PORT}` (default `8080`) → container port 80.
- MySQL is internal to the Compose network (`db:3306`) and not published to the host.
- `php artisan migrate --force` runs automatically when the app container starts. Seeding is a one-time manual step.
- The image contains the app code (no source bind-mount). After code changes, rebuild with `docker compose up -d --build`.
- A `scheduler` service runs `php artisan schedule:work` for due scheduled tasks (e.g. inactive-super cleanup).

Useful commands:

```bash
docker compose logs -f app
docker compose logs -f scheduler
docker compose exec app php artisan migrate:status
docker compose exec app php artisan users:prune-inactive-supers --dry-run
docker compose down          # containers removed, database volume kept
docker compose down -v       # also removes the database volume
```

## Local Apache vhost (without Docker)

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan jwt:secret
# Set DB_HOST=127.0.0.1 and APP_URL=http://family-tree-api in .env
php artisan migrate --seed
```

An example vhost is provided in `family-tree-api.vhost.conf`. It points `DocumentRoot` at `public/`, enables `.htaccess` rewrites, and forwards the `Authorization` header:

```bash
sudo cp family-tree-api.vhost.conf /etc/apache2/sites-available/family-tree-api.conf
echo "127.0.0.1 family-tree-api" | sudo tee -a /etc/hosts
sudo a2enmod rewrite
sudo a2ensite family-tree-api
sudo systemctl reload apache2
```

Then use **http://family-tree-api/api/v1**.

> If you hit a 500 on the first request, make sure `storage/` and `bootstrap/cache/` are writable by the web server:
> `sudo chown -R $USER:www-data storage bootstrap/cache && chmod -R ug+rwX storage bootstrap/cache`.

## Frontend / CORS

The frontend calls this API by its reachable address (LAN IP, Tailscale host, or subdomain). Configure for your setup:

```env
# The API's own canonical URL (used for generated links)
APP_URL=http://192.168.1.50:8080

# Frontend origin(s) that call the API (comma-separated). Include every origin
# the frontend is opened from (subdomain/LAN/Tailscale), e.g.:
# CORS_ALLOWED_ORIGINS=https://family-tree.abdullah-alaswad.link,http://192.168.1.50:3000,http://your-server.tailnet.ts.net:3000
CORS_ALLOWED_ORIGINS=http://localhost:3000

# Only when a reverse proxy terminates TLS in front of the app
TRUSTED_PROXIES=
```

- `APP_URL` can be a LAN IP (`http://192.168.1.50:8080`), a Tailscale address (`http://myhost.tailnet.ts.net:8080`), or a public subdomain (`https://api.example.com`). It does not restrict which hosts are accepted.
- `CORS_ALLOWED_ORIGINS` must contain the **frontend page origin(s)** (scheme + host + port, where the browser loads the app from), not the API address. Use `*` only for development.
- `TRUSTED_PROXIES` is needed when a reverse proxy/TLS terminator sits in front of the app (set IPs/CIDRs, or `*` only when proxy IPs are unknown).

> **Mixed content:** an `https://` frontend cannot call an `http://` API (LAN/Tailscale) — browsers block it. If the frontend is served over HTTPS, expose the API over HTTPS too (or load the frontend over HTTP on the same network).

Restart the app/container after changing these values.

## Environment variables

| Variable | Purpose |
| --- | --- |
| `APP_NAME`, `APP_ENV`, `APP_DEBUG`, `APP_URL` | Standard Laravel app settings. `APP_URL` must match the URL you call (include `APP_PORT` for Docker). |
| `APP_PORT` | Host port mapped by Docker Compose to the app (container port 80). Default: `8080`. |
| `CORS_ALLOWED_ORIGINS` | Comma-separated browser origins allowed by CORS. `*` allows all (development only). |
| `TRUSTED_PROXIES` | Comma-separated proxy IPs/CIDRs (or `*`) whose forwarded headers are trusted. Empty when accessed directly. |
| `APP_KEY` | Laravel encryption key — generate with `php artisan key:generate`. |
| `JWT_SECRET` | HMAC secret used to sign JWTs — generate with `php artisan jwt:secret`. Never commit it. |
| `DATA_ENCRYPTION_KEY` | Base64 32-byte key for reversible encryption of personal data. Generate with `echo "base64:$(openssl rand -base64 32)"`. Back it up — losing it makes stored data unreadable. |
| `JWT_TTL` | Token lifetime in minutes (default `60`). |
| `DB_CONNECTION`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` | MySQL connection. Use `DB_HOST=db` inside Docker, `127.0.0.1` on the host. |
| `DB_ROOT_PASSWORD` | MySQL root password used only by the Docker Compose database service. |
| `SESSION_DRIVER`, `CACHE_STORE`, `QUEUE_CONNECTION` | Kept `array`/`sync`: no persistence, no extra tables. |
| `LOG_CHANNEL`, `LOG_LEVEL`, `BCRYPT_ROUNDS` | Logging and hashing settings. |

## API endpoints

All endpoints are prefixed with `/api/v1`. Everything except `register` and `login` requires `Authorization: Bearer <token>`.

| Method | Path | Access | Description |
| --- | --- | --- | --- |
| POST | `/register` | public | Create an unassigned `editor` admin. |
| POST | `/login` | public | Exchange email/password for a JWT. |
| POST | `/logout` | authenticated | Stateless logout; client discards the token. |
| GET | `/me` | authenticated | Current admin. |
| GET/POST | `/families` | list: scoped / create: `super` | List owned/assigned families; super creates a family they own. |
| GET/PUT/DELETE | `/families/{family}` | scoped (update/delete: owner only) | Manage a family. |
| GET | `/families/{family}/tree` | scoped | Nested persons (roots with children). |
| GET/POST | `/persons` | scoped | List or create persons in an allowed family. |
| GET/PUT/DELETE | `/persons/{person}` | scoped | Manage a person. |
| GET/POST | `/users` | `super` | List/create admins in the super's families. |
| GET/PUT/DELETE | `/users/{user}` | `super`, scoped | Manage an admin. A super cannot delete themselves or another super. |

Example:

```bash
TOKEN=$(curl -s -X POST http://localhost:8080/api/v1/login \
  -H 'Content-Type: application/json' \
  -d '{"email":"super@example.com","password":"password"}' | php -r 'echo json_decode(stream_get_contents(STDIN), true)["token"];')

curl -H "Authorization: Bearer $TOKEN" http://localhost:8080/api/v1/families
```

The seeder creates `super@example.com` (owns "Doe Family"), `admin@example.com` (assigned to it), a second super/family to demonstrate isolation, and sample persons. Password for all seeded users: `password`.

## Maintenance

- `last_login_at` is recorded on each successful login.
- `users:prune-inactive-supers` removes super users who have not logged in for 90 days (or never logged in and were created more than 90 days ago). Use `--days=` to change the threshold and `--dry-run` to preview.
- The command is scheduled daily via `routes/console.php`; the Docker `scheduler` service runs it. On a non-Docker server, add `* * * * * php artisan schedule:run` to cron.
- **Destructive:** deleting a super owner cascades to their owned families and all persons in those families (database FK cascades). Review with `--dry-run` before enabling in production.

## Tests

```bash
php artisan test
```

58 PHPUnit feature tests cover authentication, encryption at rest, CORS headers, family isolation, role denials, reader read-only access, validation, policy matrices, the family tree endpoint, and inactive-super pruning.

> Tests use the database configured in `.env` and run `migrate:fresh` on it — **do not run them against a database holding data you want to keep**.
