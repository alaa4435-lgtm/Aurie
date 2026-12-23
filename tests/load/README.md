# Load test: 100 learners at the same time

`load-test.php` logs in N learners, then for a number of rounds has **all of them at the same moment** open the
dashboard, a guide page and the workspace, and save code. It reports, per step, the number of requests, errors,
the median (p50), p95 and slowest response time, and how long the whole wave took.

It never calls an AI mentor route and never sends an email (the accounts are already verified).

## What to install on Windows

Nothing: the runner is plain PHP with the `curl` extension, which Herd's PHP already has.

(If you prefer k6 later: `winget install k6 --source winget`. Not needed for this test.)

## Run it

From the project folder, in PowerShell:

```powershell
# 1. Safety switches for the run (put them back afterwards, see step 5)
#    In .env:  MAIL_MAILER=log   and   AI_FAKE=true
php artisan config:clear

# 2. Create 100 verified learners at @loadtest.aurie.test, each with a project whose workspace is open.
#    Their emails and the shared password go to tests/load/users.json (gitignored).
php artisan aurie:load-users --count=100

# 3. Run: 100 learners at once, 3 rounds
php tests/load/load-test.php --base=http://127.0.0.1:8000 --users=100 --rounds=3

# 4. Remove the load-test learners (only @loadtest.aurie.test accounts and their projects)
php artisan aurie:load-users --delete

# 5. Put .env back:  MAIL_MAILER=smtp   and   AI_FAKE=false
php artisan config:clear
```

Options: `--base` (site address), `--users` (how many of the created learners take part), `--rounds`,
`--timeout` (seconds per request, default 120).

## Which server you test matters

- `php artisan serve` (PHP's built-in server) answers **one request at a time** on Windows, so with 100 learners
  each request waits for the ones in front of it. The test shows that the app stays correct under load
  (no errors), but the waiting times measure the queue, not the app.
- For realistic numbers, run it against a server with several PHP workers: Herd's nginx + PHP (start the Herd app,
  then `--base=http://<your-site>.test`), or the production server.

## Speed of single pages

`php artisan aurie:benchmark` measures each main page inside the app (no web server), with the fake AI mentor
and no email, in a database transaction that is rolled back. `--runs=7` sets the number of timed runs,
`--sql` lists queries that run more than once on a page (to find N+1 problems).
