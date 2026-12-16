# Intern Tracker

A small web app for tracking internship applications on a Kanban board, from "not applied yet" to "offer".
Built with plain PHP and MySQL, without a framework, so every part of the request cycle, the SQL and
the security controls is written and explained by hand.

> The interface is in Bahasa Melayu (for example *Belum apply* = not applied yet, *Tambah* = add).
> The code comments are in Bahasa Melayu as well.

![Kanban board with summary cards, categories and company types](docs/screenshots/papan.png)

## Features

- **Kanban board** with one column per stage: *Belum apply*, *Dah apply*, *Interview*, *Offer*, *Reject*.
- **Change status from the card.** Every change is also written to a `status_history` table, inside a
  transaction, so the history and the application never disagree.
- **Deadline and follow-up reminders.** Cards show "closes in N days" before you apply, and a follow-up
  reminder 7 days after you apply.
- **Edit an application** (company, role, link, dates, status). A status change made here is written to
  `status_history` as well.
- **Status history timeline** on the edit page: every status change with its date and time, newest first.
- **Internship categories** (Software Engineering, Data Analytics, Data Science / AI, Cybersecurity, and more).
  Inside each status column, cards are grouped by category in a fixed order, newest first within a category.
- **Company type** (MNC, GLC, large local company, SME, startup, government agency, other), shown as a small badge on each card.
- **Search and filter** by company or role, by status, by category (including "no category"), and by company type.
- **Summary cards**: total applications, how many were sent, how many need action now, and the interview rate.
- **Dashboard** with charts: how many applications reached each stage (from the status history, so an
  interview that later ended in a rejection still counts), applications by category and by company type,
  applications sent per week, and the closest deadlines. Charts are plain HTML and CSS with a table view
  for each, and one bar colour that was checked for colour-blind readers.
- **Accounts.** Register, log in and log out; each user sees only their own applications.
- **Light and dark mode**, saved in the browser. The layout is responsive down to phone width.
- **Works without JavaScript.** JS only adds conveniences (auto-submit on status change, the theme
  toggle, the delete confirmation).

| Dark mode, filtered by category | Phone |
|---|---|
| ![Dark mode filtered by category](docs/screenshots/papan-gelap.png) | <img src="docs/screenshots/telefon.png" alt="Phone layout" width="260"> |

| Log in | Add an application |
|---|---|
| ![Log in page](docs/screenshots/log-masuk.png) | ![Add application form](docs/screenshots/tambah.png) |

## Tech stack

| Layer | Choice |
|---|---|
| Backend | PHP 8 (no framework), PDO |
| Database | MySQL / MariaDB (XAMPP) |
| Frontend | HTML, CSS (custom properties, grid), vanilla JavaScript |
| Auth | PHP sessions, `password_hash()` / `password_verify()` |
| Tests | PHPUnit 9.6 (installed with Composer, dev only) |

## Security

Security was the main learning goal of this project. What is in place, and where:

| Risk | How it is handled | Where |
|---|---|---|
| SQL injection | All queries use PDO prepared statements with `?` placeholders. Real prepares (`ATTR_EMULATE_PREPARES = false`). In the search query only fixed SQL fragments are concatenated; user input always goes through parameters. `LIKE` wildcards in search input are escaped. | `db.php`, `index.php` |
| XSS | Every value printed into HTML goes through `e()`, a wrapper around `htmlspecialchars(..., ENT_QUOTES)`. | `db.php`, all pages |
| CSRF | Every POST form carries a random 64-character token stored in the session, checked with `hash_equals()`. A missing or wrong token returns 403. Logout is protected too. | `auth.php` |
| Changes through plain links | Status change, delete and logout accept POST only (405 otherwise), so a link or an `<img>` tag on another site cannot trigger them. | `kemaskini_status.php`, `padam.php`, `logout.php` |
| Passwords | Stored with `password_hash()` (bcrypt, salted). Old hashes are upgraded on login with `password_needs_rehash()`. Passwords over 72 bytes are rejected instead of being silently cut by bcrypt. | `daftar.php`, `login.php` |
| Account enumeration | Login shows the same message for an unknown email and a wrong password, and runs `password_verify()` against a dummy hash when the email does not exist, so response time does not reveal it either. | `login.php` |
| Password guessing (brute force) | Failed logins are recorded per email and per IP. After 5 failures for one email, or 20 from one IP, within 15 minutes, login answers 429 with a `Retry-After` header and does not check the password at all (even a correct one). Unknown emails are limited the same way, so the limit does not reveal which accounts exist. The limit expires by itself instead of locking the account, so nobody can lock someone else out for good. Only `REMOTE_ADDR` is used for the IP; `X-Forwarded-For` is ignored because a client can fake it. | `had_login.php`, `login.php` |
| Session fixation | `session_regenerate_id(true)` on login and register; `session.use_strict_mode` on. | `auth.php` |
| Session cookie theft | Cookie is `HttpOnly` and `SameSite=Lax`, and `Secure` when served over HTTPS. | `auth.php` |
| IDOR (editing someone else's data) | Every query on `applications` includes `AND user_id = ?` with the logged-in user's id. Changing an id in the form or URL returns 404. | all data pages |
| Race conditions | Status change reads the row with `SELECT ... FOR UPDATE` inside a transaction. | `kemaskini_status.php`, `edit.php` |
| Invalid input | One shared validation function for add and edit: required company, `http(s)://` links only (blocks `javascript:` links), real calendar dates, length limits. | `permohonan.php` |
| Leaked credentials | Database settings live in `config.php`, which is in `.gitignore`. `config.example.php` is the template. | `.gitignore` |

## Running it locally (XAMPP)

1. Install [XAMPP](https://www.apachefriends.org/) with PHP 8.0 or newer, and start **Apache** and **MySQL**.
2. Put this folder in `C:\xampp\htdocs\intern-tracker` (or your system's `htdocs`).
3. Create the database: open phpMyAdmin (`http://localhost/phpmyadmin`), go to **Import**, and import
   `database.sql`. This creates the `intern_tracker` database and its three tables.
4. Copy `config.example.php` to `config.php` and fill in your MySQL details.
   The example already matches a default XAMPP install (`root`, empty password).
5. Open `http://localhost/intern-tracker/`, click **Daftar** (register), and create an account.

### Upgrading an existing database

If you created the database before a feature was added, run the files in `migrasi/` once, in order,
from phpMyAdmin (select `intern_tracker` → **SQL** tab → paste → **Go**). Existing data is kept.
A fresh install from `database.sql` does not need them.

| File | Adds |
|---|---|
| `migrasi/001_kategori.sql` | `applications.kategori` (internship category) |
| `migrasi/002_jenis_syarikat.sql` | `applications.jenis_syarikat` (company type) |
| `migrasi/003_cubaan_login.sql` | `cubaan_login` table (login rate limiting). Login fails without it. |

## Running the tests

There are two test suites (99 tests in total):

| Suite | What it checks | Needs |
|---|---|---|
| **Unit** (50) | Form validation (`javascript:` links, impossible dates, fake categories), HTML escaping, date formatting, and that the PHP lists stay in sync with `database.sql` and `style.css` | Nothing |
| **Integrasi** (49) | The real app over HTTP: login and registration, dashboard counts (only the user's own data), login rate limiting (including expiry, simulated by moving stored timestamps back), session ID change on login, cookie flags, CSRF on every POST form, IDOR (user B cannot view, edit, change or delete user A's data), status history, cascade delete, POST-only actions | MySQL and `config.php` |

```
composer install                          # once: installs PHPUnit into vendor/
vendor/bin/phpunit                        # run everything
vendor/bin/phpunit --testsuite Unit       # fast, no database
```

```
OK (99 tests, 448 assertions)
```

The integration suite starts a temporary PHP server on `127.0.0.1:8099` and uses a **separate database,
`intern_tracker_test`**, which it creates from `database.sql` and empties before every test. As a safeguard
it refuses to run against any database whose name does not end in `_test`. If MySQL or `config.php` is not
available, the integration tests are skipped instead of failing.

To check that the tests really catch problems, security code was broken on purpose (removing the CSRF check,
removing `AND user_id = ?`, removing `session_regenerate_id()`, turning off `HttpOnly`, skipping the login rate limit, and more): every
change made at least one test fail.

A GitHub Actions workflow (`.github/workflows/tests.yml`) runs the unit tests on PHP 8.0, 8.1, 8.2 and 8.3
(the integration tests are skipped there because it has no MySQL). It is currently started manually from
the Actions tab.

## Project structure

```
intern-tracker/
├── index.php              Kanban board, search/filter and summary cards
├── dashboard.php          Charts: stages reached, by category, by company type, per week, closest deadlines
├── tambah.php             Add application form (insert + first history row, in one transaction)
├── edit.php               Edit an application (update + history row if the status changed) and its status timeline
├── permohonan.php         Shared helpers: read and validate application input, date and status formatting
├── borang_permohonan.php  Shared form HTML used by tambah.php and edit.php
├── kemaskini_status.php   POST: change status, write status_history
├── padam.php              POST: delete an application (history is removed by ON DELETE CASCADE)
├── login.php              Log in
├── had_login.php          Login rate limiting (failed attempts per email and per IP)
├── daftar.php             Register
├── logout.php             POST: log out
├── auth.php               Session setup, login guard, CSRF helpers
├── asas.php               Status / category / company-type lists and the e() escaping helper (no database)
├── db.php                 PDO connection (loads asas.php)
├── nav.php                Shared header and SVG icons
├── style.css              All styles (light and dark themes)
├── app.js                 Theme toggle, auto-submit, delete confirmation
├── database.sql           Database schema (for a fresh install)
├── tests/                 PHPUnit unit tests; tests/Integrasi/ has the HTTP + database tests
├── phpunit.xml            PHPUnit settings
├── composer.json          Dev dependency: PHPUnit
├── migrasi/               Upgrade scripts for an existing database
├── config.example.php     Template for config.php (config.php is not committed)
└── docs/screenshots/      Images used in this README
```

## Database

- `users`: `email` (unique) and `password_hash`.
- `applications`: one row per application, owned by a user (`ON DELETE CASCADE`). `kategori` is a
  nullable `VARCHAR`; the allowed values live only in the `KATEGORI` constant in `db.php`, so adding a
  category is a one-line change with no database migration. `jenis_syarikat` (company type) works the
  same way, with its values in `JENIS_SYARIKAT`.
- `status_history`: one row per status change (`status_lama` → `status_baru`, with a timestamp).
  The first row of each application has `status_lama = NULL`.
- `cubaan_login`: failed login attempts (email, IP, time) for rate limiting. Rows older than a day are
  deleted automatically.

## Known limitations

These are deliberate scope limits for now, not hidden problems:

- **Rate limiting assumes no proxy.** If the app is put behind a reverse proxy or CDN, every request
  shows the proxy's IP, so the per-IP limit must be changed to read the real client address.
- **No password reset.** There is no email sending in the project.
- **The status list is defined twice**: as an `ENUM` in `database.sql` and as the `STATUS` constant in
  `asas.php`. A test fails if the two ever differ, but adding a status still means changing both.
- **No browser tests.** JavaScript behaviour (theme toggle, auto-submit, delete confirmation) is checked by hand.

## What I learned

- Writing safe dynamic SQL (search and filter) without string-building user input into queries.
- Why data-changing actions must be POST, and how CSRF tokens complete that protection.
- Using transactions so that two related writes succeed or fail together.
- Rate limiting logins with a time window instead of a permanent lockout, and why that matters.
- Conditional aggregation (`SUM(condition)`) to compute several counts in one query.
- Progressive enhancement: build the page to work with plain HTML forms first, then add JavaScript.
