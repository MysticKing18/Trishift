# TriShift on Vercel + Neon

This repository is prepared to run the existing Laravel app in a Vercel container function using FrankenPHP. The app remains Laravel/Blade; Vercel routes requests to Laravel's `public/index.php` through Caddy. No deployment is performed by this change.

## Required Vercel setup

1. Connect this project to Vercel using the repository that contains these files. Vercel should detect `Dockerfile.vercel` and select its Container preset. This setup does not need `vercel.json`.
2. In **Project → Settings → Environment Variables**, configure each environment separately. Do not add a database value with a `VITE_` prefix.
3. Generate an `APP_KEY` locally with `C:\xampp\php86\php.exe artisan key:generate --show`, then paste it directly into Vercel's sensitive environment-variable field. Keep it out of the repository and chat. Use a different stable key for Preview and Production.
4. Set `APP_URL` to the matching HTTPS Preview or Production URL/domain. Keep `SESSION_DOMAIN` unset so cookies remain host-only.
5. Attach the appropriate Neon branch to each environment. Preview/Development must use a non-production branch; Production must use the intended production branch. Use Neon’s pooled connection URL for web runtime traffic.
6. Deploy a Preview first, run the checks below, then promote through the Vercel dashboard only after approval.

### Environment variables

Set these values in Vercel, selecting the indicated environment. Values marked as secrets must be stored as sensitive variables.

| Variable | Development / Preview | Production |
|---|---|---|
| `APP_NAME` | `TriShift` | `TriShift` |
| `APP_ENV` | `production` | `production` |
| `APP_DEBUG` | `false` | `false` |
| `APP_KEY` | Unique stable secret for the environment | Unique stable secret for the environment |
| `APP_URL` | HTTPS Vercel Preview URL | HTTPS production domain |
| `DB_CONNECTION` | `pgsql` | `pgsql` |
| `DATABASE_URL` | Neon **pooled** URL for development/staging branch (secret) | Neon **pooled** URL for production branch (secret) |
| `SESSION_DRIVER` | `database` | `database` |
| `SESSION_SECURE_COOKIE` | `true` | `true` |
| `SESSION_DOMAIN` | Leave unset | Leave unset |
| `CACHE_STORE` | `database` | `database` |
| `LOG_CHANNEL` | `stderr` | `stderr` |
| `LOG_LEVEL` | `warning` | `warning` |
| `QUEUE_CONNECTION` | `database` | `database` |

The app accepts `DATABASE_URL` (used by the Neon Vercel integration) and retains `DB_URL` support for existing local setups. Do not set both to different databases. The pooled URL should include Neon’s SSL requirements, as supplied by its Connect dialog/integration. `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, and `DB_PASSWORD` are not needed when using the URL form. `MAIL_*` settings are currently unnecessary for the inspected app: mail is configured to log locally and no queued mail flow was found. Configure a real mail provider only if password reset or other outbound mail is introduced.

## Database setup and migrations

- Run migrations against the Neon development/staging branch first and verify the resulting schema and login flow.
- Do not run migrations during image build, container startup, or on every request. Run each migration once as a controlled step.
- Before production migrations, take a Neon backup/restore point, check `php artisan migrate:status`, review pending migrations, and confirm the rollback path. Never use `migrate:fresh`, `db:wipe`, or a production reset.
- Run production migrations only after Preview is accepted, from a trusted local checkout with the appropriate production Vercel variables loaded, or another controlled operator environment. Prefer Neon’s direct/unpooled connection for one-off migrations if required by the migration tool; keep that value out of the web runtime configuration. Do not paste it into chat.
- Create the first owner/admin account through the existing `trishift:create-admin` command against the intended database, using a protected operator environment. Do not seed demo accounts into Production.

## Runtime compatibility notes

- Laravel database sessions and database cache are configured as the persistent stores. Their tables must exist before login/use; verify migrations on the target branch.
- Laravel storage, compiled views, temporary files, and logs use the container's writable `/tmp` area. They are ephemeral by design. The inspected application does not save uploaded files permanently: CSV imports are capped at 1 MiB, read from the request temp file, and exports stream from the database. Use object storage if permanent uploads/reports are added later.
- Logs go to stderr for Vercel runtime logs. Vercel's function body limit can reject larger requests; current CSV import limit is below the documented default, but keep this limit in mind if it changes.
- The app has a database queue setting, but no queued jobs or worker were found during the source scan. If jobs are added, configure a separate supported worker/daemon rather than expecting the HTTP container to run a permanent queue listener.
- `APP_KEY` is deliberately not baked into the image. Missing `APP_KEY` will prevent secure sessions/cookies from working.
- The container must listen on Vercel's `$PORT` (defaults to 80). Caddy routes Laravel and serves Vite-built files from `public`.

## Local verification before Preview

From PowerShell in the repository:

```powershell
docker build -f Dockerfile.vercel -t trishift-vercel-check .
```

If Docker builds successfully, start the image with a disposable test `APP_KEY` and no production database values, then request `/up`. This checks container startup and Laravel routing only; it does not verify Neon connectivity, migrations, or authentication. Do not paste real secrets into terminal screenshots or logs.

This checkout currently has no `.git` metadata and no Vercel CLI was available during preparation, so it cannot be imported/deployed from this local folder yet. The deployment owner must either connect the team's source repository to Vercel or install/authenticate the Vercel CLI and link this project. Do not promote a deployment to Production as part of the initial setup.

The PHPUnit configuration explicitly forces test environment variables to SQLite `:memory:` and disables `DB_URL`, because feature tests use `RefreshDatabase`. Never run those tests against a Neon connection. The local PHP installation must have `pdo_sqlite` enabled; the test suite passed in this review with the installed SQLite extension loaded for the PHPUnit process.

## Deployment gate

Do not promote to Production until a Preview deployment has passed: `/up`, CSS/JS and image loading, login/logout and session persistence across requests, role-specific routing and access restrictions, a harmless database-backed screen, CSV import/export within supported limits, and Vercel runtime log review. Test migrations on Preview first. Rotate the previously exposed Neon credential before configuring the Production URL.
