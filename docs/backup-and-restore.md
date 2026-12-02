# Backup and restore (S4-08)

All production data (members, reviews, lists, watchlists, movie nights, discussions, notifications) is in one database: the **Supabase Production** project (PostgreSQL). This page covers how it is backed up, how to restore it, and the results of the restore drill.

> The ticket was written for Azure Database for MySQL. Production moved to Supabase PostgreSQL in Sprint 3, so this ticket uses `pg_dump`/`pg_restore` and Supabase's own backups instead of `mysqldump` and MySQL Flexible Server backups.

## 1. What is backed up

| Backup | What | Where | Kept | Made by |
|---|---|---|---|---|
| **Before every production deploy** | `public` schema: all tables and data, as a `pg_dump` custom-format file `backup-<build number>.dump` | Artifact `db-backup` on the pipeline run in Azure DevOps | With the run: *Project settings → Pipelines → Settings → Days to keep runs* (30 days; check it stays at 30) | `deploy/webapp-steps.yml`, step **Back up database (pg_dump)**, production only |
| **Supabase daily backups** | Whole database | Supabase dashboard → *Database → Backups* | Depends on the plan: Pro keeps 7 days; Free has no downloadable backups | Supabase |
| **Supabase point-in-time restore** | Any second in the retention window | Supabase dashboard | Paid add-on, only if enabled | Supabase |

Our Supabase plan, checked on <date>: **<Free / Pro>**. Screenshot: `docs/images/backup/supabase-backups.png`.

**How the deploy backup works (FR-2):**
- Order in the production stage: download the app → **back up the database** → publish `db-backup` → configure the website → deploy the ZIP → health check.
- `deploy/startup.sh` runs `php artisan migrate --force` when the new version starts, so the backup is always taken **before** any migration.
- The step runs with `set -euo pipefail`. If `pg_dump` fails (wrong password, Supabase unreachable), or the file has fewer than 10 tables with data, the job stops. The new version is not deployed and no migration runs (AC-2).
- `pg_dump` runs inside the `postgres:17-alpine` Docker image, so the client is never older than the server.
- Credentials come from the `movieapp-production` variable group (`DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, secret `DB_PASSWORD`). The connection uses SSL (`PGSSLMODE=require`), and nothing secret is printed.
- Use Supabase's **session pooler** (port 5432) or the direct host in `DB_HOST`. The transaction pooler (port 6543) doesn't work with `pg_dump`.
- **Duration (NFR-1, < 2 minutes):** the step prints its time, for example `Backup backup-20261205.1.dump: 1.2M, 38 tables, 14 s`.

**Not covered (known risks):**
- Uploaded avatars in `storage/app/public` are not backed up. Members would have to upload them again.
- The Supabase `auth`/`storage` schemas are not used by the app and are not in the dump.
- Geo-redundant backups aren't included (paid).

## 2. Who may restore

- **Into production:** only with the agreement of **two teammates**, written in the team channel before starting (BR-2). One of them is Ahmad or Hussein (see the runbook "Who to call").
- **Into a copy** (drill, investigation): any teammate.
- Backup files contain personal data. They stay in Azure DevOps (artifacts) and Supabase, never on laptops, in e-mail or in Git (BR-1). Local practice uses the **Development** database, which only has demo data.

## 3. How to restore

### Path A: Supabase dashboard (whole database, fastest)
1. Supabase → Production project → *Database → Backups*.
2. Pick the day (or the point in time, if point-in-time restore is enabled) → *Restore*. Supabase takes the project offline while it restores.
3. When it's back: open `/up` and `/login`, and look at the S4-07 dashboard for errors.

### Path B: from a pipeline backup (one deploy back)
1. Azure DevOps → *Pipelines → CI - Laravel tests* → the production run **before** the bad deploy → *Related → Published → db-backup* → download `backup-<build>.dump`. Do this on the Azure-hosted agent or through Path C. Don't keep the file on a laptop.
2. Restore into the target database:
   ```bash
   pg_restore --clean --if-exists --no-owner --no-privileges --exit-on-error \
     --host=<host> --port=5432 --username=<user> --dbname=postgres backup-<build>.dump
   ```
   `--clean --if-exists` replaces the tables that are in the backup. Rows created after the backup are lost.
3. Run `php artisan migrate:status` against it. Every migration in the backup's code shows *Ran*.

### Path C: restore drill pipeline (a copy, safe)
`azure-pipelines-restore-drill.yml` ("DB restore drill" pipeline, manual):
1. *Run pipeline → Resources → ci* → pick the production run with the backup → *Run*.
2. It restores into an empty PostgreSQL 17 container on the build agent, runs `php artisan migrate:status`, counts rows in `users`, `reviews`, `movie_lists`, `movie_nights` and `discussion_messages`, and prints the duration.
3. The container and the agent are deleted at the end.

### Local practice (Development database only, AC-4)
You need Docker Desktop (S3-22). These commands copy the **Dev** database into a local container:

```bash
docker run --rm -d --name pg-practice -e POSTGRES_PASSWORD=practice -p 55432:5432 postgres:17-alpine
docker exec -e PGPASSWORD=<dev password> -e PGSSLMODE=require pg-practice \
  pg_dump --format=custom --no-owner --no-privileges --schema=public \
  --host=<dev pooler host> --port=5432 --username=<dev user> --dbname=postgres --file=/tmp/dev.dump
docker exec pg-practice pg_restore --clean --if-exists --no-owner --no-privileges \
  -U postgres -d postgres /tmp/dev.dump
docker exec pg-practice psql -U postgres -d postgres -c "select count(*) from users"
docker stop pg-practice
```

## 4. Restore drill results (FR-3, AC-3)

| Date | Who | Source | Path | Duration | users | reviews | movie_lists | movie_nights | discussion_messages | Same as production? |
|---|---|---|---|---|---|---|---|---|---|---|
| <date> | <name> | run <build number> | C (drill pipeline) | <n> s | | | | | | <yes/no> |

How we compared: the counts from the drill log against the same `select count(*)` in the Supabase SQL editor (Production), taken right after the backup's deploy.

Evidence: `docs/images/backup/` (artifact on the run, drill log, the Supabase backups page).

## 5. Checks (acceptance)

| AC | Check | Evidence |
|---|---|---|
| AC-1 | A production run shows `db-backup` published **before** "Deploy application ZIP" | screenshot of the run |
| AC-2 | A run with a wrong `DB_PASSWORD` stops at "Back up database" and the deploy steps are skipped | screenshot (use a temporary branch and a test variable group, never production) |
| AC-3 | Drill table above filled, and the counts match | drill run log |
| AC-4 | A teammate follows "Local practice" and gets the same `users` count as Dev | their comment on the PR |
