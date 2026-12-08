# FreelanceAI - PUSL2019 Information Management & Retrieval coursework

A quick guide to what we built for our PUSL2019 Information Management & Retrieval coursework, how the code connects, and how to run it. We also added short comments at the top of the key files so it is easy to follow along.

FreelanceAI connects clients with AI freelancers for custom projects (with proposals and skill matching) and ready-made services. Instead of locking users into one role at sign up, one account can hold both a `ClientProfiles` row and a `FreelancerProfiles` row.

## Live site

https://freelanceai.studentworkings123.workers.dev

Hosted on Azure Container Apps with the database on Azure SQL. Both scale down when idle, so the first visit after a quiet spell can take 10 to 20 seconds. Log in with any demo account below.

## Why we chose this stack

Everyone in our group already had sound knowledge in PHP, so we went with plain PHP 8.5.13 (no framework or ORM). Each URL maps straight to one file in `public/` that you can read top to bottom. We used `php:8.5-apache` (8.5.13) to stay clear of recent widespread PHP vulnerabilities while keeping support for Microsoft's `pdo_sqlsrv` driver.

We put the real business rules in SQL Server 2022 (`database/`) instead of only in PHP: stored procedures (`sp_CreateProject`, `sp_SubmitProposal`, `sp_AssignFreelancer`) handle multi-step writes, triggers (`trg_Assignments_AfterInsert`, `trg_Payments_StatusGuard`) cascade statuses and lock paid records, and `sp_MatchFreelancers` ranks talent by matching skills. We run both PHP and SQL Server in Docker so every teammate gets the same environment without local setup headaches, and we used Tailwind CSS (standalone v4 CLI, no Node needed) for quick, consistent styling.

## How the code connects

- Every page loads `src/bootstrap.php` first for sessions, the PDO connection (`src/db.php`), auth guards (`src/auth.php`), and CSRF checks on POST requests.
- Every query uses PDO prepared statements. When a procedure raises a `50001+` error via `THROW`, `src/db.php` shows that message directly in the UI.
- Shared payment, review, and cancellation logic for both projects and orders lives in `src/engagement.php` and `src/partials/job-panel.php`.

## Setup

Start a SQL Server 2022 container if you do not have one running:

```sh
docker run -d --name sqlserver2022 -e ACCEPT_EULA=Y -e MSSQL_SA_PASSWORD='YourStrong!Pass1' \
  -p 1433:1433 mcr.microsoft.com/mssql/server:2022-latest
```

Run the SQL scripts in order (`01_create_tables.sql` first as `sa`, then `02` through `06`), copy `.env.example` to `.env`, and start the app:

```sh
cp .env.example .env
docker compose up -d --build
```

Open http://localhost:8000.

## Demo accounts & flows to test

All sample accounts use the password `NSBM@2026`:

| Email | What to test |
| --- | --- |
| `group1project@freelanceai.com` | Admin (`/admin/` overview, user moderation, `/admin/reports.php`) |
| `tharindu.silva@gmail.com` | Client with open projects (`/project.php?id=13` shows `sp_MatchFreelancers` + hiring) |
| `kasun.perera@students.nsbm.ac.lk` | Both client and freelancer profiles (`/dashboard.php` Hiring/Working tabs) |
| `malith.g@students.nsbm.ac.lk` | Freelancer (`/projects.php`, sending proposals) |
| `dilan.e@gmail.com` | Suspended account (blocked at login) |

To check the price snapshot rule, open `/order.php?id=2` (bought at `$250` before the service price changed to `$300`). Admin access can only be set in SQL (`UPDATE Users SET IsAdmin = 1 WHERE Email = '...'`).

## Files

| Path | What is inside |
| --- | --- |
| `database/01_create_tables.sql` – `06_sample_data.sql` | Schema (`FreelanceAI`, `group1project` login, 16 tables), functions, views, procedures, triggers, sample rows |
| `database/07_queries.sql`, `08_checks.sql` | Reporting queries and 19 negative constraint/rule checks |
| `src/` | Shared PDO, auth/CSRF, engagement helpers, header/footer |
| `public/` | One PHP file per page (admin under `public/admin/`) |
| `styles/input.css` | Tailwind source (rebuild with `./tailwindcss -i styles/input.css -o public/assets/app.css --minify`) |
| `docker/` | PHP 8.5 + Apache Dockerfile with `msodbcsql18` and `pdo_sqlsrv` |

Payments are simulated inside the database. We left out milestones, live messaging, file uploads, and email resets to keep the focus on the database design.
