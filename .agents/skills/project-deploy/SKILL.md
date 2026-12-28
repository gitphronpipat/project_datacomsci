---
name: project-deploy
description: Safe production deployment checklist and Docker Compose update workflow for CS-DocProject. Use before pushing to main, deploying to the server, or troubleshooting git pull / config:cache / Collabora production issues.
---

# CS-DocProject Production Deployment (`project-deploy`)

## Production Topology
- **Web container (`csmju_web`):** port `4010` -> `https://projects.csmju.com`
- **Collabora container (`collabora`):** port `4011` -> `https://collabora.csmju.com` (`ssl.termination=true`)
- **PostgreSQL (`pc_csmjudb`):** host port `5435` -> container `5432`
- **Branch:** deploy from `main` (`origin/main`)

## Pre-Deploy Checklist (Local)
1. Run `php -l` on all modified PHP files and `routes/web.php`.
2. Run `node --check` on all modified JS files.
3. Confirm no `dd()`, `dump()`, `var_dump()`, or test routes/files remain (`tools/` and `docs/` are in `.gitignore`).
4. Do not commit local test artifacts under `public/document/student/` or secrets in `.env*`.
5. Keep any inline class declared in `routes/web.php` wrapped with `if (!class_exists('...')) { ... }` (and helpers with `if (!function_exists('...'))`).
6. Confirm no PHP `env()` calls exist outside `config/*.php` (use `config('collabora.*')`, `config('app.url')`, `config('services.*')`).
7. Commit and push to `origin main`.

## Safe Update Sequence (Server)
Always chain critical commands with `&&` so Docker never silently rebuilds stale code if `git pull` fails:

```bash
cd ~/project_datacomsci && \
git config core.fileMode false && \
git checkout -- docker-compose.yml storage/ && \
git checkout main && \
git pull origin main && \
git log -1 --oneline && \
sed -i 's/- "9980:9980"/- "4011:9980"/' docker-compose.yml && \
sed -i 's/ssl.termination=false/ssl.termination=true/' docker-compose.yml && \
sed -i 's/- "5432:5432"/- "5435:5432"/' docker-compose.yml && \
docker compose up -d --build && \
docker compose exec web chown -R 0:33 /var/www/html/storage/app /var/www/html/storage/logs /var/www/html/public/document /var/www/html/public/profile_image && \
docker compose exec web chmod -R 775 /var/www/html/storage/app /var/www/html/storage/logs /var/www/html/public/document /var/www/html/public/profile_image && \
docker compose exec web php artisan optimize:clear && \
docker compose exec web php artisan config:cache && \
docker compose exec web php artisan view:cache
```

## Recurring Pitfalls Prevented
- **`chmod -R 775` breaks future `git pull`:** Always run `git config core.fileMode false` on Linux so permission changes do not appear as `M`.
- **Silent stale Docker builds:** Use `&&` and verify `git log -1 --oneline` matches the pushed commit hash.
- **`Cannot declare class AdminAuthMiddleware` on `config:cache`:** Keep `if (!class_exists(...))` guards around all 4 inline middleware classes in `routes/web.php`.
- **`env()` returns `null` after `php artisan config:cache`:** Always read `COLLABORA_URL`, `WOPI_HOST`, `COLLABORA_INTERNAL_URL`, `APP_URL`, and `DB_ADMIN_URL` via `config/collabora.php`, `config/app.php`, and `config/services.php` instead of `env()`.
- **Secrets:** Never commit SSH passwords, server credentials, or `.env` files to Git or docs.
