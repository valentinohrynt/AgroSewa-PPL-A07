# Wasmer Hobby Deployment

This repository is prepared for a **non-commercial demo or academic deployment** on Wasmer Edge Hobby.

> Wasmer Hobby is restricted to personal, non-commercial projects. Do not use this plan for a paid service or a commercial AgroSewa operation.

## Current build-system workaround

The root `Anybuild` file uses Debian Trixie's native PHP 8.4 CLI packages for build-time PHP. The previous `mise:github:adwinying/php` source currently publishes only a Windows asset for PHP 8.4.29, which cannot run in Wasmer's `linux-x64` build container.

The build explicitly installs PHP 8.4 CLI and the Laravel/Composer extensions from Debian, then checks that the CLI is PHP 8.4.x before Composer runs. Composer platform checks remain enforced; the build does not use `--ignore-platform-reqs`.

The Laravel provider is configured with `phpix = True`, and the custom build explicitly adds the PHPix `8.4` runtime line to `serve_deps`; Debian installs PHP CLI patch `8.4.29` for build-time Composer and Artisan tasks. This is required because the Debian PHP CLI is build-only; Wasmer needs PHPix as the deployed runtime engine. The standard Laravel start command is overridden to `phpix -S 0.0.0.0:$PORT -t public`, which invokes the Wasmer PHPix runtime rather than a build-container PHP binary. PHPix worker threads are set to 4. The Vite build remains part of the build pipeline, and the project explicitly allows the pinned `esbuild@0.21.5` install script required by Vite.

The file uses the standard Laravel provider for runtime serving and overrides the post-deployment migration to include `--force`.

## Deployment configuration

The root `app.yaml` provisions the following resources on the first Wasmer deployment:

- PHP/Laravel application from this repository.
- One managed MySQL database.
- One persistent volume mounted at `/app/public/storage` for product images.
- App and database pinned to `fr-roub1` (Roubaix, France), the currently documented Wasmer region that supports both managed databases and volumes.
- InstaBoot warm-up request for `/`.

The `owner` field is currently set to `valentinohrynt`. Confirm that this is the namespace shown in your Wasmer account before deploying.

Check that both Composer and Vite build steps complete successfully. The final build artifact must contain `public/build/manifest.json`.

## Required Wasmer secrets

After creating/importing the app, add these secrets in the app's Secrets/Environment settings:

- `APP_KEY`: a production application encryption key. Generate once if required; do not commit it.
- `APP_URL`: the final HTTPS URL assigned to the Wasmer app.

Do not put passwords, `APP_KEY`, or database credentials in `app.yaml`, source code, or Git.

The managed database injects `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USERNAME`, and `DB_PASSWORD`. Laravel's MySQL config uses `DB_NAME` as the fallback for `DB_DATABASE`.

## First database migration

The application uses database-backed sessions and cache on Wasmer. The sessions migration is included in this repository.

Wasmer Hobby does not include SSH/SFTP access. After the first database is provisioned, run migrations from a local Windows checkout:

```powershell
git pull origin main
.\scripts\wasmer-migrate.ps1
```

The script prompts for the Wasmer database credentials and the same `APP_KEY` configured in Wasmer. It keeps TLS negotiation enabled while disabling only public-root certificate-chain verification, as required for Wasmer's private database CA. Values are held in the current PowerShell process only and removed afterward. Your local PHP CLI must have `pdo_mysql` enabled, and your network must allow outbound access to the database host and port.

Do not run the existing seeders blindly. Some legacy seeders truncate tables before inserting their predefined data. Review the required initial data and seeders before running any `db:seed` command.

## Storage and runtime behavior

- Product images are written to the persistent volume through `PUBLIC_STORAGE_ROOT`.
- The public disk URL remains `/storage/...`; keep the volume mount path unchanged across redeploys.
- Cache and sessions use MySQL rather than per-instance local files.
- Queue connection is `sync`; there is no separate queue worker on Hobby.
- Product listing pages calculate current rental status from active rental dates. This avoids dependence on a background scheduler for visible equipment availability.

## Hobby limits to plan around

Current published Hobby allowances include:

- 6 active CPU hours per month.
- 1 million requests and 150 GB bandwidth per month.
- 1 GB package storage and 1 GB volume storage.
- 100 MB managed database storage.
- No Cron jobs, SSH/SFTP, or built-in SMTP.

The managed database is in France. Pinning the app to the same region avoids cross-region app-to-database calls, but Indonesian users may experience additional network latency.

Hobby has low-priority execution and is suitable for a small demo, not a production service with availability guarantees. Monitor CPU and database usage in the Wasmer dashboard.
