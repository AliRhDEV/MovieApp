# Move the Production database from Singapore to Paris

Our Production website runs on Azure in **Spain Central**, but its Supabase
database is in **Singapore**. Every query travels halfway around the world and
back, which makes Production slow. The Development database is already in Paris
and is fine.

Supabase cannot change the region of an existing project. The way to move is:
create a new project in Paris, copy the data into it, and point the website at it.

**Only Production changes.** Development, Staging and everyone's local setup stay
as they are. No code changes and no pull request are needed.

| | |
|---|---|
| Time needed | About 1 hour |
| Website downtime | About 15–30 minutes (the site is stopped while the data is copied) |
| Risk | Low: the old database is never modified, so you can always switch back (step 10) |

---

## Before you start

You need:

- [ ] Access to the Supabase project that holds **Production** (the one whose host contains `ap-southeast-1`).
- [ ] The Production database password. If nobody has it, reset it in Supabase: **Project Settings → Database → Reset database password**. If you reset it, you must also update it in Azure (step 8) or the site stops working.
- [ ] Access to the **Azure Portal** (resource group `rg-movieapp-g5`, Web App `movieapp-g5-prod`).
- [ ] Access to **Azure DevOps → Pipelines → Library** (variable group `movieapp-production`).
- [ ] A computer with a normal terminal (PowerShell on Windows is fine).

Tell the team when you will do it, and choose a quiet time. Nobody should merge
into `main` while you are working.

> **Keep the copy private.** The file you create in step 5 contains every
> member's email address and password hash. Do not put it in the repository,
> do not send it in chat, and delete it when you are finished (step 11).

---

## Step 1 — Write down what Production looks like now

1. Open the **old** (Singapore) project in Supabase and go to **SQL Editor**.
2. Run this and note the PostgreSQL version (for example `PostgreSQL 15.8` or `17.4`):

   ```sql
   select version();
   ```

3. Run this and **save the result** (copy it into a text file). You will compare it in step 7:

   ```sql
   select table_name,
          (xpath('/row/c/text()',
                 query_to_xml(format('select count(*) as c from public.%I', table_name),
                              false, true, '')))[1]::text::int as rows
   from information_schema.tables
   where table_schema = 'public' and table_type = 'BASE TABLE'
   order by table_name;
   ```

   It lists every table with its number of rows.

---

## Step 2 — Create the new project in Paris

1. In the Supabase dashboard choose **New project**.
2. Fill in:
   - **Name:** `movieapp-production-paris`
   - **Database password:** generate a strong one and save it in the team's password manager. You need it in steps 6 and 8.
   - **Region:** **West EU (Paris)**, also shown as `eu-west-3`. This is the whole point, so double-check it.
   - If the form offers a choice about the **Data API** (sometimes under "Security options"), choose the option that turns it **off** / "connection string only". Our Laravel app connects with the database password and never uses Supabase's API, so there is no reason to expose the tables through it.
3. Wait until the project is ready (a few minutes).
4. Open **SQL Editor** in the new project, run `select version();` and note the version.

> **"You have reached the limit of free projects"?**
> A free Supabase account can have only **two active projects**, counted across
> every organisation where you are Owner or Administrator. Development and
> Production already use both. Two ways around it:
>
> - **Recommended:** a teammate who is *not* Owner/Administrator of the current
>   organisation creates the new project from their own Supabase account, then
>   invites the rest of the team to it. The old project keeps running as a fallback.
> - **Otherwise:** finish steps 3–5 first (so you have the copy on your computer),
>   check that the file is complete, then **pause** the old Production project
>   (**Project Settings → General → Pause project**). Paused projects do not count
>   towards the limit, and you can un-pause it later if you need to go back.
>   Then create the new project and continue from step 6.

---

## Step 3 — Install the PostgreSQL command-line tools

You need two programs: `pg_dump` (makes the copy) and `psql` (loads it).

1. Download the PostgreSQL installer from <https://www.postgresql.org/download/>.
   Choose the **major version of the new project** from step 2 (for example 17).
   The tools must not be older than either database.
2. In the installer you only need **Command Line Tools**. You can untick the
   server, pgAdmin and Stack Builder.
3. Open a **new** terminal and check:

   ```powershell
   pg_dump --version
   psql --version
   ```

   If Windows says the command is not found, add the `bin` folder to this
   terminal session (adjust the version number):

   ```powershell
   $env:Path += ";C:\Program Files\PostgreSQL\17\bin"
   ```

---

## Step 4 — Stop the Production website

This guarantees nobody adds a review or creates an account while you are
copying, which would otherwise be lost.

1. Azure Portal → **App Services** → **movieapp-g5-prod**.
2. Click **Stop** and confirm.
3. Open the Production URL in a browser and check that the site no longer answers.

From now until step 9 the site is offline.

---

## Step 5 — Copy the data out of Singapore

1. In the **old** project click **Connect** (top of the dashboard) and look at the
   **Session pooler** details. You need three values:
   - Host, like `aws-1-ap-southeast-1.pooler.supabase.com`
   - Port `5432`
   - User, like `postgres.abcdefghijklmnop`

   Use the **Session pooler**, not "Direct connection" (that one often needs IPv6)
   and not "Transaction pooler" (port 6543).

2. Create an empty folder **outside** the repository, for example `C:\db-move`,
   and open a terminal there.

3. Run (replace the three values in capitals):

   **Windows PowerShell**

   ```powershell
   $env:PGSSLMODE = "require"
   $env:PGPASSWORD = "OLD_DATABASE_PASSWORD"

   pg_dump --host=OLD_HOST --port=5432 --username=OLD_USER --dbname=postgres `
           --schema=public --no-owner --no-privileges --file=production.sql
   ```

   **macOS / Linux**

   ```bash
   export PGSSLMODE=require
   export PGPASSWORD='OLD_DATABASE_PASSWORD'

   pg_dump --host=OLD_HOST --port=5432 --username=OLD_USER --dbname=postgres \
           --schema=public --no-owner --no-privileges --file=production.sql
   ```

   What the options mean:
   - `--schema=public` copies only our own tables, not Supabase's internal ones.
   - `--no-owner --no-privileges` leaves out ownership details that belong to the old project.

4. Check the result:
   - The command printed no error.
   - `production.sql` exists and is not empty.
   - Open it in an editor and search for `CREATE TABLE public.users` and
     `COPY public.users`. Both must be there.

---

## Step 6 — Load the data into Paris

1. In the **new** project click **Connect** and note the **Session pooler** host
   and user. The host must contain `eu-west-3`.

2. In the same terminal and folder:

   **Windows PowerShell**

   ```powershell
   $env:PGPASSWORD = "NEW_DATABASE_PASSWORD"

   psql --host=NEW_HOST --port=5432 --username=NEW_USER --dbname=postgres `
        --file=production.sql *> restore.log

   Select-String -Path restore.log -Pattern "ERROR"
   ```

   **macOS / Linux**

   ```bash
   export PGPASSWORD='NEW_DATABASE_PASSWORD'

   psql --host=NEW_HOST --port=5432 --username=NEW_USER --dbname=postgres \
        --file=production.sql > restore.log 2>&1

   grep ERROR restore.log
   ```

3. Read what the last command prints:

   - **Nothing:** perfect.
   - **Only** `ERROR: schema "public" already exists` (possibly followed by an error
     about a comment on schema `public`): that is expected. A new Supabase project
     already has an empty `public` schema. Carry on.
   - **Anything else:** stop. Do not continue to step 8. See "If something goes wrong".

---

## Step 7 — Check that everything arrived

1. Open **SQL Editor** in the **new** (Paris) project.
2. Run the same row-count query as in step 1.
3. Compare it line by line with the result you saved. **Every table must have the
   same number of rows**, including `users`, `movies`, `reviews` and `migrations`.

If the numbers match, the copy is complete. If any number differs, stop and see
"If something goes wrong".

---

## Step 8 — Point the website at Paris

The settings live in two places. **Change both**, otherwise the next deployment
quietly switches the site back to Singapore.

Three values change. Everything else (`DB_CONNECTION=pgsql`, `DB_PORT=5432`,
`DB_DATABASE=postgres`, `DB_SSLMODE=require`) stays as it is.

| Setting | New value |
|---|---|
| `DB_HOST` | the new Session pooler host (contains `eu-west-3`) |
| `DB_USERNAME` | the new Session pooler user (`postgres.` + the new project reference) |
| `DB_PASSWORD` | the new database password |

**A. Azure Portal (what the running site uses)**

1. Azure Portal → **movieapp-g5-prod** → **Settings → Environment variables** → **App settings**.
2. Before changing anything, write down the **current** `DB_HOST` and `DB_USERNAME`
   (you need them if you have to go back).
3. Edit `DB_HOST`, `DB_USERNAME` and `DB_PASSWORD`, then click **Apply** and confirm.

**B. Azure DevOps (what every future deployment uses)**

1. Azure DevOps → **Pipelines → Library** → variable group **movieapp-production**.
2. Change the same three variables. Keep `DB_PASSWORD` marked as secret (the lock icon).
3. Click **Save**.

---

## Step 9 — Start the website and test it

1. Azure Portal → **movieapp-g5-prod** → **Start**.
2. Wait one to two minutes. On start the site runs its startup script, which also
   runs the database migrations; because the `migrations` table was copied, there
   is nothing new to run.
3. Open these and check each one:
   - [ ] `https://<production-url>/up` shows the health page.
   - [ ] `/login` loads, and you can log in with an existing account.
   - [ ] The watchlist, a movie page with reviews, and the feed show the same data as before.
   - [ ] Add a movie to your watchlist and remove it again. This proves that writing works.
   - [ ] Pages feel clearly faster than before.

If the site shows an error page, look at **Log stream** in the Web App (under
**Monitoring**) and see "If something goes wrong".

---

## Step 10 — If you need to go back

Nothing in the old database was changed, so going back is quick:

1. Put the **old** `DB_HOST`, `DB_USERNAME` and `DB_PASSWORD` back in the Azure
   Portal (step 8A) and in the variable group (step 8B).
2. If you paused the old project in step 2, un-pause it first (**Restore project**
   in the Supabase dashboard).
3. Restart the Web App.

Anything members did on the Paris database in the meantime is not in the old one.

---

## Step 11 — Finish

- [ ] Tell the team it is done and share the new connection details privately.
- [ ] Teammates who have `PROD_DB_HOST`, `PROD_DB_USERNAME` and `PROD_DB_PASSWORD`
      in their local `.env` (used for `php artisan migrate --database=pgsql_production`)
      update those three values.
- [ ] Delete `production.sql` and `restore.log` from your computer, and empty the recycle bin.
- [ ] Keep the old Singapore project for about a week as a safety net. Supabase
      pauses free projects after a week without activity; after that, delete it.

---

## If something goes wrong

| What you see | What it means | What to do |
|---|---|---|
| `pg_dump: error: server version mismatch` | Your tools are older than the database | Install the newer PostgreSQL version (step 3) |
| `password authentication failed` | Wrong password, or the user is missing the `postgres.<project-ref>` form | Copy the user again from **Connect → Session pooler**; check the password |
| `could not translate host name` or a timeout | You used "Direct connection", or the network blocks port 5432 | Use the **Session pooler** host; try another network (a phone hotspot works) |
| Step 6 shows errors other than the expected one | The load is incomplete | Do **not** switch the site. In the new project's SQL Editor run `drop schema public cascade; create schema public;`, then repeat step 6. If it fails again, start the old site (step 9 without step 8) and ask for help |
| Row counts differ in step 7 | Same as above | Same as above |
| Site shows "500 Server Error" after step 9 | Usually a typo in `DB_HOST`, `DB_USERNAME` or `DB_PASSWORD` | Check the three values in the Azure Portal, click **Apply**, restart |
| Site works but is still slow | It may still point at Singapore | Check that `DB_HOST` in the Azure Portal contains `eu-west-3` |

At any point before step 8 you can simply **Start** the Web App again: it still
uses Singapore and nothing has changed for members.

---

## References

- Supabase: [Change project region](https://supabase.com/kb/troubleshooting/change-project-region-eWJo5Z)
- Supabase: [Available regions](https://supabase.com/docs/guides/platform/regions)
- Supabase: [Billing FAQ](https://supabase.com/docs/guides/platform/billing-faq) (two active free projects; paused projects do not count)
- Supabase: [Securing your API](https://supabase.com/docs/guides/api/securing-your-api) (turning the Data API off)
- Our own setup: `README.md`, sections "Shared Supabase databases" and "Deployment — S3-03"
