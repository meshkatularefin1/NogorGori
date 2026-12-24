# NogorGori

**Report local problems. Support your community. Track solutions.**

NogorGori is a civic problem reporting and tracking platform for Bangladesh (CSE370 Database Systems project). Residents report local problems such as broken roads, piled-up garbage or broken streetlights, upvote what their neighbours reported, and get notified when the work is done. Ward officers see their own ward's reports, take responsibility for them and record the completed work. Admins moderate reports, comments and accounts.

Built with **HTML, CSS, vanilla JavaScript, PHP 8 (PDO) and MySQL/MariaDB**, to run on **XAMPP**.

---

## Features

| # | Feature | Where |
|---|---|---|
| 1 | Resident registration (name, NID, email, ward; email and NID unique) and login; banned/removed accounts can't sign in | `signup.php`, `signin.php`, `includes/auth.php` |
| 2 | News feed: location, category, title, description, date, upvotes, status, assigned officer; most upvoted first, then newest; removed reports hidden | `resident/index.php`, `api/reports.php`, `ReportModel::search` |
| 3 | Filters: category, district, ward, preset period or a custom date range | `includes/partials/feed.php`, `assets/js/feed.js` |
| 4 | Compose a report; starts as `Reported` with a first status-history row | `resident/create-report.php` |
| 5 | Similar-report suggestion (same ward + road + category) before saving, and one upvote per resident per report | `ReportModel::findSimilar`, `api/vote.php` |
| 6 | Officer ward dashboard: only the officer's ward, sorted by upvotes | `officer/index.php` |
| 7 | Take a report: assignment + status `Assigned/In Progress` + history, in one transaction | `officer/take.php`, `WorkflowModel::take` |
| 8 | Work Done: only the assigned officer; cost, workers, time, notes, date; one per report | `officer/complete.php`, `WorkflowModel::complete` |
| 9 | Points per completion and the monthly Top 5 | `leaderboard.php`, `WorkflowModel::topThisMonth` |
| 10 | Resident report history with full status history; pop-up notification until read | `resident/my-reports.php`, `includes/layout/header.php` |
| 11 | Admin soft-delete of users, reports and comments (flag + reason + admin id) and a removal log | `report.php`, `admin/users.php`, `admin/removed.php` |
| 12 | Warnings with category, description and deadline; ban/remove only after an unresolved warning's deadline | `admin/warnings.php`, `WarningModel` |
| – | Comments on reports (removed ones hidden) | `report.php`, `CommentModel` |
| – | Role-based access on every page and action | `require_role()` on every page and endpoint |

**Status flow:** `Reported` → `Assigned/In Progress` → `Work Done`. Every change is saved in `status_history` with the user and the time.

**Points:** 10 for each completed report, plus 1 for each upvote it had (set in `includes/config.php`).

---

## Project structure

```
nogorgori/
├── index.php                  Landing page (Sign Up / Sign In)
├── signup.php                 Account-type choice + Resident / Officer forms
├── signin.php                 Single sign-in (email + password)
├── logout.php                 POST-only logout (CSRF protected)
├── report.php                 Report detail (all roles; actions depend on the role)
├── leaderboard.php            Monthly Top 5 officers (all roles)
├── resident/
│   ├── index.php              News feed + filters + upvotes
│   ├── create-report.php      Compose a report (with similar-report suggestion)
│   ├── my-reports.php         Own reports, status histories, notifications
│   └── notifications.php      POST: mark notifications as read
├── officer/
│   ├── index.php              Ward dashboard (own ward only, by upvotes)
│   ├── take.php               POST: take a report
│   └── complete.php           Work Done form
├── admin/
│   ├── login.php              Admin login (admins only)
│   ├── index.php              Overview + all reports
│   ├── users.php              Accounts: remove (soft delete), warn
│   ├── warnings.php           Issue / resolve warnings, ban or remove after the deadline
│   └── removed.php            Removal log (reports, comments, accounts)
├── api/
│   ├── reports.php            JSON feed (filters + pagination)
│   └── vote.php               POST: upvote (residents)
├── includes/                  (blocked from the web by .htaccess)
│   ├── bootstrap.php, config.php, db.php, helpers.php, auth.php, validation.php
│   ├── models/                LocationModel, CategoryModel, UserModel, ReportModel, VoteModel,
│   │                          CommentModel, NotificationModel, WorkflowModel, WarningModel
│   ├── partials/              feed.php, location-fields.php
│   └── layout/                header.php (nav, notification pop-up, warning banner), footer.php
├── assets/                    css/style.css, js/app.js, js/forms.js, js/feed.js, img/, fonts/
└── database/
    ├── nogorgori.sql          Full schema + demo data (fresh install, resets the database)
    └── migration_phase2.sql   Upgrades an existing Phase 1 database in place
```

---

## Setup (XAMPP)

1. Install XAMPP with **PHP 8.0+** and start **Apache** and **MySQL**.
2. Copy the `nogorgori` folder to `C:\xampp\htdocs\nogorgori`.
3. Database, choose one:
   - **Fresh install (recommended):** phpMyAdmin → **Import** → `database/nogorgori.sql` → **Go**. ⚠️ It runs `DROP DATABASE IF EXISTS nogorgori`, so it resets all data.
   - **Keep your Phase 1 data:** phpMyAdmin → **Import** → `database/migration_phase2.sql`. Run it once. Notes on how old data is converted are at the top of the file.

   Command line: `C:\xampp\mysql\bin\mysql.exe -u root --default-character-set=utf8mb4 < C:\xampp\htdocs\nogorgori\database\nogorgori.sql`
4. Open <http://localhost/nogorgori/>.

If your MySQL user, password or port differ, edit `includes/config.php` (or set the `NOGORGORI_DB_HOST`, `NOGORGORI_DB_PORT`, `NOGORGORI_DB_NAME` environment variables).

---

## Demo accounts

All logins use **Sign In**. Admins can also use the bottom-right **Admin** button.

| Role | Email | Password | Notes |
|---|---|---|---|
| **Admin** | `admin@nogorgori.local` | `12345678` | |
| Officer | `rafiqul.islam@nogorgori.local` | `Password@123` | Dhaka, Ward 14 – Dhanmondi. Has 2 reports in progress, 1 waiting (#0019), 15 points last month only |
| Officer | `nusrat.jahan@nogorgori.local` | `Password@123` | Chattogram, Ward 21 – Jamal Khan |
| Officer | `tanvir.ahmed@nogorgori.local` | `Password@123` | Sylhet, Ward 13 – Zindabazar |
| Officer | `mehedi.hasan@nogorgori.local` | `Password@123` | Dhaka, Ward 1 – Uttara |
| Resident | `ayesha@nogorgori.local` | `Password@123` | Dhaka, Ward 14. Has an unread "work done" pop-up |
| Resident | `mahmud@nogorgori.local` | `Password@123` | Dhaka, Ward 7. Unread pop-up; one resolved warning |
| Resident | `farzana@nogorgori.local` | `Password@123` | Chattogram, Ward 21. Unread pop-up |
| Resident | `sabbir@nogorgori.local` | `Password@123` | Sylhet, Ward 13. Active warning, deadline not reached |
| Resident | `jannat@nogorgori.local` | `Password@123` | Rajshahi, Ward 9 |
| Resident | `imran@nogorgori.local` | `Password@123` | Khulna, Ward 16. **Unresolved warning past its deadline** – the admin can ban him |
| Resident | `tahmina@nogorgori.local` | `Password@123` | Dhaka, Ward 1 |
| Resident | `rakib@nogorgori.local` | `Password@123` | **Banned** – sign-in is refused |

Passwords are stored as bcrypt hashes (`password_hash`). **Change the admin password before any real deployment.**

The seed also has 24 reports in all three statuses (one removed as spam), 62 upvotes, 4 completions (3 this month, 1 last month), comments (one removed) and 4 warnings.

### Officer sign up

Officer sign up only succeeds when the official email, designation, district and ward match an unclaimed row in `officer_registry`. Free roster entries:

| Official email | Designation | District | Assigned Ward |
|---|---|---|---|
| `kamrul.hasan@nogorgori.local` | Conservancy Inspector | Dhaka | Ward 7 – Mirpur |
| `shirin.sultana@nogorgori.local` | Sub-Assistant Engineer | Rajshahi | Ward 9 – Shaheb Bazar |
| `abdul.karim@nogorgori.local` | Assistant Engineer | Khulna | Ward 16 – Sonadanga |

Admins can't register through sign-up; insert them directly (`role = 'admin'`, `password_hash` from PHP's `password_hash()`).

---

## Database design

```
districts 1──* wards 1──* reports *──1 categories
                 │          │ │ │ └──* votes *──1 users        (PK report_id + user_id)
                 │          │ │ └────* comments *──1 users
                 │          │ └──────* status_history *──1 users
                 │          └── 0..1 report_assignments ──1 users (officer)
                 │                         └── 0..1 work_completions
                 └──* users ──* notifications, ──* warnings (resident, admin)
officer_registry ──> wards, users
```

| Table | Key constraints |
|---|---|
| `districts` | `name` UNIQUE |
| `wards` | FK → districts; UNIQUE(`district_id`, `ward_number`) |
| `categories` | `name`, `slug` UNIQUE; `is_active` |
| `users` | `role` ENUM(resident, officer, admin); `email` UNIQUE; `nid` UNIQUE; composite FK (`ward_id`, `district_id`) → wards; CHECK residents/officers have a ward; CHECK officers have a designation; `account_status` ENUM(active, banned, removed) with CHECK that banned/removed rows have a reason and admin id |
| `reports` | FKs to reporter, ward, category, removing admin; `status` ENUM(Reported, Assigned/In Progress, Work Done); soft delete (`removed_flag`, `removal_reason`, `removed_by_admin_id`) with CHECK that they are set together |
| `votes` | PRIMARY KEY(`report_id`, `user_id`) – one upvote per resident per report |
| `comments` | FKs; same soft-delete columns and CHECK as reports |
| `report_assignments` | UNIQUE(`report_id`); composite FKs (`report_id`, `ward_id`) → reports and (`officer_id`, `ward_id`) → users, so **the database rejects an officer taking a report from another ward** |
| `status_history` | FKs to report and user; CHECK `old_status <> new_status` |
| `work_completions` | UNIQUE(`report_id`); FK (`report_id`, `officer_id`) → report_assignments, so **only the assigned officer can complete it**; CHECK cost, workers, time, points ≥ 0 |
| `notifications` | FKs; `is_read` CHECK IN (0, 1) |
| `warnings` | FKs to resident and admin; category ENUM; `warning_status` ENUM(active, resolved); `action_taken` ENUM(none, banned, removed); CHECK `deadline > issued_at` |

Upvote counts come from `votes` and the assigned officer from `report_assignments`, so neither is stored twice. Taking a report and completing work each run in one transaction with the report row locked (`SELECT … FOR UPDATE`). Everything uses InnoDB, `utf8mb4` and Bangladesh time (`+06:00`).

---

## Demo walkthrough

1. **Similar report:** sign in as `ayesha@…` → *Report a problem* → Dhaka, Ward 14 – Dhanmondi, road `Satmasjid Road`, category *Water Mismanagement*. You are shown report #0001 and can upvote it, or submit yours anyway.
2. **Take + complete:** sign in as `rafiqul.islam@…` → *Take* #0019 → *Mark Work Done* → fill in cost, workers, time. He now appears in *Top officers*.
3. **Notification:** sign in as `ayesha@…` → the pop-up shows "Work is done on your report #0019" until *Mark as read*.
4. **Moderation:** as admin open any report → *Remove report* with a reason → it disappears from the feed and appears in *Removal log*.
5. **Ban:** as admin → *Warnings* → Imran's warning shows *Deadline passed* → *Ban account* → `imran@…` can no longer sign in.

---

## Test checklist

| # | Test | Expected |
|---|---|---|
| 1 | Sign up as a resident without NID, then with an existing email, then with an existing NID; finally with valid details. Sign in as `rakib@…` | Errors for the first three; the fourth lands on the feed. Rakib: "This account has been banned" |
| 2 | Open the resident feed | Most upvoted first, each row shows location, category, title, description, date, upvotes, status, officer; spam report #0022 is absent |
| 3 | Filter by *Unclaimed Vehicles*; by district *Chattogram*; by ward 21 – Jamal Khan; by a date range | Only matching reports; count updates; "Clear filters" resets |
| 4 | Submit a new report | Success page; `reports.status = 'Reported'`; one `status_history` row with `old_status` NULL |
| 5 | Upvote a report, then reload and try again (or POST `api/vote.php` twice) | First: count +1, button shows *Upvoted*. Second: HTTP 409 "already upvoted"; still one `votes` row |
| 6 | As Rafiqul open the dashboard; open `report.php?id=3` (Ward 21) | Only Ward 14 reports, by upvotes. Other ward: "Officers can only open reports from their own ward" |
| 7 | Rafiqul takes #0019; tries to take it again; POSTs `officer/take.php` with `report_id=2` (Ward 7) | Status *Assigned/In Progress*, his name shown, one assignment + one history row. Second take: "already been taken". Other ward: refused |
| 8 | Nusrat opens `officer/complete.php?id=19`; Rafiqul submits negative cost, then valid data | Nusrat refused. Negative values rejected. Valid: *Work Done*, one completion row with points, history row, notification |
| 9 | Open *Top officers* | At most 5 officers, points only from this calendar month (Rafiqul's 15 points from last month don't count) |
| 10 | Sign in as the reporter; *Mark as read*; open *My reports* | Pop-up shows until read, then not again; history lists every status change |
| 11 | As admin remove a comment and a report with a reason; remove a user | Rows still in the database with `removed_flag`/`account_status`, reason and admin id; hidden from residents; listed in the removal log; removed user can't sign in |
| 12 | As admin ban Sabbir (deadline not reached), then ban Imran (deadline passed) | Sabbir: "deadline has not passed yet". Imran: banned, his open session ends, sign-in refused; warning shows *Active* + *Account banned* |
| RBAC | As a resident open `officer/index.php` and `admin/users.php`; as an officer open `resident/create-report.php`; as admin open `officer/index.php`; signed out open `api/reports.php` | Each is redirected to its own portal; the API returns 401 |
| DB | Run the INSERTs in "Database design" by hand, e.g. a second vote, an assignment across wards, a negative cost, a deadline in the past | Each is rejected by a PRIMARY KEY, FOREIGN KEY, UNIQUE or CHECK constraint |

---

## Security measures

- PDO prepared statements everywhere, with native prepares (`EMULATE_PREPARES = false`)
- bcrypt password hashing, automatic rehashing, and a constant-time dummy check for unknown emails
- CSRF tokens on every POST form and on the upvote API, including logout
- Session ID regenerated on login; HttpOnly, SameSite=Lax cookies; strict session mode; a banned or removed account's open session ends on its next request
- Role guards on every page, action and API endpoint (`require_role`)
- All output escaped (`e()` in PHP, `escapeHtml` in JS); "return to" paths are restricted to this site
- `includes/` and `database/` blocked from the web via `.htaccess`
- Generic error pages; set `APP_DEBUG` to `true` in `config.php` only while developing

---

## Troubleshooting

| Problem | Fix |
|---|---|
| "Could not connect to the database" | Start MySQL in XAMPP, import `nogorgori.sql`, and check the credentials in `includes/config.php` |
| "Unknown column … removed_flag" or similar | The database is still on Phase 1: import `nogorgori.sql` or run `migration_phase2.sql` |
| CSS/JS not loading, or links go to the wrong place | Make sure the folder is `htdocs/nogorgori`, or set `APP_BASE_URL` in `config.php` |
| "Your session expired" on submit | The page was open too long or cookies are blocked. Reload the page and try again |
| Top 5 is empty / Today filter shows nothing | Seed data is timed relative to the import. Import `nogorgori.sql` again |
