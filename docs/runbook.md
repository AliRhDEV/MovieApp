# Production runbook (S4-07)

What to do when an alert e-mail arrives. Every alert goes to the whole team through the
action group `ag-movieapp-team`, so **whoever sees it first** answers in the team chat
("I'm on it") and follows the section below. Anyone in the team can do every step.

| Alert | Fires when | Section |
|---|---|---|
| `alert-prod-down` / `alert-staging-down` | `/up` fails from at least one test location for 10 minutes | [App down](#app-down) |
| `alert-prod-5xx` / `alert-staging-5xx` | more than 10 HTTP 5xx answers in 5 minutes | [Server errors](#server-errors) |
| `alert-prod-slow` / `alert-staging-slow` | average response time above 3 s for 10 minutes | [Slow responses](#slow-responses) |
| `alert-tmdb-failures` | more than 20 «TMDB request failed» log lines in 10 minutes | [TMDB failures](#tmdb-failures) |

All resources are in the resource group **rg-movieapp-g5** (Azure portal). The websites are
`movieapp-g5-prod` and `movieapp-g5-staging`; the logs are in the Log Analytics workspace
`law-movieapp-g5`; the availability tests are in Application Insights `ai-movieapp-g5`.

## First checks for any alert

1. **Is it real?** Open the site's `/up` and `/login` in a browser.
2. **What changed?** Azure DevOps → Pipelines → the last run on `dev` (staging) or `main`
   (production). A deployment in the last hour is the most likely cause.
3. **Logs.** Portal → the website → *Log stream* for live output, or Log Analytics
   `law-movieapp-g5` → *Logs* with the queries below.

```kusto
// Last errors written by Laravel (stderr)
AppServiceConsoleLogs
| where TimeGenerated > ago(1h)
| where ResultDescription has_any ("ERROR", "CRITICAL", "TMDB request failed")
| project TimeGenerated, _ResourceId, ResultDescription
| order by TimeGenerated desc

// Server errors by page
AppServiceHTTPLogs
| where TimeGenerated > ago(1h) and ScStatus >= 500
| summarize Errors = count() by CsUriStem, ScStatus
| order by Errors desc
```

## App down

**Meaning:** the availability test cannot get a 200 from `/up`. Members cannot use the site.

1. Portal → the website → *Overview*: is it **Running**? If it is stopped, press *Start*.
2. *Diagnose and solve problems* → *Availability and Performance*: a crash loop usually means
   `deploy/startup.sh` failed (a migration error or a missing setting).
3. *Log stream*: look for the startup script output and PHP fatal errors.
4. Fixes, in this order:
   - **Restart** the website (*Overview* → *Restart*) and wait 2 minutes.
   - If it started failing right after a deployment, **roll back**: open the previous green
     pipeline run on `main` and re-run its *Deploy_Production* stage (needs a teammate's
     approval; see «Rollback» in the README). For staging, re-run the previous green run on `dev`.
   - If the database is down, check the Supabase status page and the `DB_*` settings in the
     variable group.
5. The alert closes by itself after `/up` answers 200 again.

## Server errors

**Meaning:** more than 10 answers with status 500-599 in 5 minutes.

1. Run the two log queries above: which page, which error?
2. One page failing after a deployment → roll back (see *App down* step 4) and open a Bug work
   item for the owner of that feature.
3. Every page failing → usually configuration: an expired `APP_KEY`, database password or
   OAuth secret in the variable group. Fix the value in Azure DevOps → *Library*, then re-run
   the deployment so the setting reaches the website.

## Slow responses

**Meaning:** the average answer took more than 3 seconds for 10 minutes.

1. Is TMDB slow? Check <https://status.themoviedb.org> and the TMDB section below.
2. Is the database slow? Supabase dashboard → *Reports* → query performance.
3. Website → *Metrics* → CPU and memory of plan `plan-movieapp-g5`. Near 100 % for a long
   time → restart; if it comes back, scale the plan up for the demo week.

## TMDB failures

**Meaning:** our calls to TMDB keep failing. Pages that only need TMDB show
«Movies are temporarily unavailable»; cached movies (S3-40) still show their last copy.

1. Find the status in the log line: `AppServiceConsoleLogs | where ResultDescription has "TMDB request failed"`.
   - **401**: the token is wrong or was revoked → create a new read access token on
     themoviedb.org (*Settings → API*), put it in `TMDB_READ_ACCESS_TOKEN` in the variable
     group (secret) and re-run the deployment.
   - **429**: rate limited → wait 10 minutes; the cache absorbs most traffic.
   - **5xx or connection error**: TMDB itself is down → check <https://status.themoviedb.org>;
     nothing to fix on our side, the alert closes when TMDB is back.

## Who to call

| Area | First | Then |
|---|---|---|
| Hosting, pipeline, monitoring | Ali RAHAL | Ahmad DBOUK |
| Database, backups ([backup-and-restore.md](backup-and-restore.md)) | Ahmad DBOUK | Hussein HEJAZI |
| TMDB, recommendations, search | Mohamadmehdi CHAMAS | Ali RAHAL |
| Accounts, security | Ahmad DBOUK | Ali RAHAL |

## Testing the alerts (on staging first)

| Test | How | Expected |
|---|---|---|
| App down | Portal → `movieapp-g5-staging` → *Stop*; wait 10 minutes; then *Start* | «Staging: /up is failing» e-mail, then a «Resolved» e-mail |
| TMDB failures | Set a fake `TMDB_READ_ACCESS_TOKEN` on staging, open 25 movie pages, restore the token | «TMDB failures» e-mail; the lines are visible with the query above |
| No personal data | Log Analytics: `AppServiceConsoleLogs \| where ResultDescription has "@"` | No member e-mail addresses |
