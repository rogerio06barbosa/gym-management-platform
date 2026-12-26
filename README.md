# Apex Gym — Gym Management Platform

FEUP LTW project (group `ltw10g03`): a gym management web platform written in server-rendered PHP with a SQLite database. Members browse and enroll in fitness classes, view trainer profiles and equipment availability, manage their membership plan, and review classes. Trainers maintain their public profile and class rosters. Admins manage users, the class catalog and equipment from a dashboard backed by a JSON API.

There is no framework, package manager or build step: PHP pages query SQLite through PDO and render HTML directly, with vanilla JavaScript for live schedule/notification polling and the admin dashboard tables.

## Table of contents

- [Features](#features)
- [Tech stack](#tech-stack)
- [Repository layout](#repository-layout)
- [Requirements](#requirements)
- [Quick start](#quick-start)
- [Rebuilding the database](#rebuilding-the-database)
- [Demo credentials](#demo-credentials)
- [Pages and access by role](#pages-and-access-by-role)
- [Membership plans](#membership-plans)
- [Architecture](#architecture)
- [Security notes](#security-notes)
- [Database](#database)
- [Notes and known limitations](#notes-and-known-limitations)
- [License](#license)

## Features

**All users:**

- [x] Register a new account (password minimum 8 characters).
- [x] Log in and out, with login-attempt rate limiting per IP.
- [x] Edit their profile, including name, username, password, and profile photo upload.

**Members:**

- [x] Browse the schedule of available fitness classes, filtering by category, trainer, day or time of day (morning / afternoon / evening), with live capacity refresh every 30 seconds.
- [x] Enroll in and cancel enrollment from classes, subject to capacity and to the weekly class limit of their membership plan.
- [x] Join the waitlist of a full class (Premium plan only); when a spot opens, the first person on the waitlist is automatically enrolled and notified.
- [x] View trainer profiles, including their specializations, certifications, rating and the classes they teach.
- [x] Check the current availability of equipment in the main training area (Basic and Premium plans only; Free plan users are redirected to the membership page).
- [x] Leave and edit ratings (1–5 stars) and reviews for classes they are enrolled in; the trainer's public rating is recalculated from class reviews.

**Trainers:**

- [x] Manage their public profile, including bio, specializations, and certifications.
- [x] View the roster of members enrolled in their classes.
- [x] Track their assigned class schedule in a trainer dashboard.

**Admins:**

- [x] Manage members and trainers (create, update, assign/remove roles, and deactivate accounts) from the admin dashboard.
- [x] Manage the class catalog (create, edit, and remove classes) and assign trainers to them.
- [x] Manage equipment in the main training area (add, update availability status, and remove items).
- [x] Elevate a user to admin status (the logged-in admin cannot remove their own admin privileges or deactivate their own account).
- [x] Oversee and ensure the smooth operation of the entire system.

**Extra:**

- [x] Membership plans (Free / Basic / Premium) with upgrade/downgrade support.
- [x] Class waitlist — auto-enrolled when a spot opens, with in-app notification (Premium only).
- [x] In-app notification system with Ajax polling every 30 seconds (enrollments, cancellations, waitlist updates).

## Tech stack

| Layer | Technology |
| --- | --- |
| Server | PHP ≥ 8.0 (uses `match`, arrow functions and `str_contains`), PDO with the SQLite driver |
| Database | SQLite — single file `database/gym.db`, foreign keys enforced (`PRAGMA foreign_keys = ON` in `database/db.php`) |
| Frontend | HTML rendered by PHP pages, hand-written CSS (`css/`, one file per component area), vanilla JavaScript (`js/`) using `fetch` polling |
| Assets | Images in `content/images/`; user-uploaded avatars in `content/uploads/avatars/` |

No Composer, npm or build tooling is used.

## Repository layout

| Path | Contents |
| --- | --- |
| `index.php` | Home page: hero, statistics, first classes and trainer highlights from the database |
| `pages/` | Server-rendered pages: `schedule`, `trainers`, `trainer`, `equipment`, `membership`, `profile`, `profile_edit`, `review`, `login`, `register`, `admin_dashboard`, `trainer_dashboard`, `trainer_edit`, `trainer_roster` |
| `actions/` | POST handlers: `enroll.php` (enroll / cancel / waitlist / leave waitlist) and `logout.php` |
| `api/` | JSON endpoints: `api_admin.php` (admin dashboard operations), `api_notifications.php`, `api_schedule.php` (live capacity) |
| `templates/` | Shared `nav.php`, `footer.php` and `toasts.php` partials |
| `utils/` | `session.php` (session/CSRF/flash messages), `users.php` (`User` model), `security.php` (sanitization, escaping, rate limiting, notifications), `setup_trainer_users.php`, `setup_admin_users.php` |
| `database/` | `db.php` (PDO connection), `gym.db` (seeded SQLite snapshot), seed scripts (`users.sql`, `admins.sql`, `trainers.sql`, `schedule.sql`, `classes.sql`, `equipment.sql`) and migrations (`migrate_add_trainers.sql`, `migrate_memberships_waitlist.sql`, `migrate_reviews.sql`, `migrate_security_notifications.sql`) |
| `css/` | Component stylesheets (base, nav, hero, cards, forms, membership, admin, trainer dashboard, responsive, …) |
| `js/` | `admin.js`, `notifications.js`, `schedule_live.js`, `password.js`, `profile_details.js` |
| `content/` | Class/equipment images (`images/`) and uploaded avatars (`uploads/avatars/`) |

## Requirements

- PHP ≥ 8.0 with the `pdo_sqlite` extension.
- `sqlite3` CLI, only needed to rebuild the database from the SQL scripts.
- A web browser. No other services are required.

## Quick start

A seeded database (`database/gym.db`) is committed to the repository, so the platform runs as-is:

```sh
php -S localhost:9000
```

Then open <http://localhost:9000> in a browser.

## Rebuilding the database

To recreate `database/gym.db` from scratch, first move the existing snapshot aside, then apply the seed and migration scripts **in this order** (later scripts drop/recreate or extend earlier tables, and `migrate_add_trainers.sql` adds `trainer_id` to `classes`):

```sh
mv database/gym.db database/gym.db.bak

sqlite3 database/gym.db < database/users.sql
sqlite3 database/gym.db < database/admins.sql
sqlite3 database/gym.db < database/trainers.sql
sqlite3 database/gym.db < database/schedule.sql
sqlite3 database/gym.db < database/classes.sql
sqlite3 database/gym.db < database/equipment.sql
sqlite3 database/gym.db < database/migrate_add_trainers.sql
sqlite3 database/gym.db < database/migrate_memberships_waitlist.sql
sqlite3 database/gym.db < database/migrate_reviews.sql
sqlite3 database/gym.db < database/migrate_security_notifications.sql

php utils/setup_trainer_users.php
php utils/setup_admin_users.php

php -S localhost:9000
```

The two setup scripts create/login-link the demo trainer and admin accounts above: `setup_trainer_users.php` links the seeded trainers to login users, and `setup_admin_users.php` creates the `admin@apexgym.com` administrator.

## Demo credentials

Seeded accounts (after running the setup scripts, or in the committed `database/gym.db`):

- `goncalo@apexgym.com` / `trainer123` (Trainer)
- `rogerio@apexgym.com` / `trainer123` (Trainer)
- `joao@apexgym.com` / `trainer123` (Trainer)
- `jcl@apexgym.com` / `trainer123` (Admin)
- `admin@apexgym.com` / `admin123` (Admin)
- *(register a new account for Member)*

These are local-development credentials only.

## Pages and access by role

| Page | Access |
| --- | --- |
| `index.php`, `pages/trainers.php`, `pages/trainer.php`, `pages/schedule.php` | Public to browse; enrolling requires login |
| `pages/login.php`, `pages/register.php` | Public |
| `pages/profile.php`, `pages/profile_edit.php`, `pages/membership.php`, `pages/review.php` | Logged-in users (reviewing also requires being enrolled in that class) |
| `pages/equipment.php` | Logged-in users on a Basic or Premium plan |
| `pages/trainer_dashboard.php`, `pages/trainer_edit.php`, `pages/trainer_roster.php` | Trainers only |
| `pages/admin_dashboard.php` | Admins only |

## Membership plans

Seeded by `database/migrate_memberships_waitlist.sql` (and re-seeded idempotently by `database/migrate_security_notifications.sql`):

| Plan | Price | Max classes/week | Notes |
| --- | --- | --- | --- |
| Free | €0.00 | 2 | Default limit also applies to users with no plan row |
| Basic | €9.99 | 5 | Adds access to the equipment page |
| Premium | €24.99 | 999 (unlimited) | Adds waitlist access and priority enrollment features |

Changing plan on `pages/membership.php` upserts the user's `user_memberships` row. The weekly limit is enforced in `actions/enroll.php` at enrollment time, and waitlist joining is restricted to Premium.

## Architecture

- **Rendering:** plain PHP pages (`index.php`, `pages/*.php`) build SQL queries with PDO prepared statements, then output HTML with shared `templates/nav.php` / `footer.php` / `toasts.php` partials. Flash messages are stored in the session and rendered as toasts.
- **State and security helpers:** `utils/session.php` wraps the PHP session (user id, role, trainer/admin ids, CSRF token, flash messages); `utils/users.php` is the `User` model (registration, authentication, profile/password/photo updates); `utils/security.php` provides sanitization/escaping (`e()`), login rate limiting, and notification helpers used across pages and actions.
- **Actions:** state-changing enrollment operations go through `actions/enroll.php` (POST + CSRF check, transactions, waitlist promotion on cancellation) rather than the pages themselves.
- **AJAX APIs:** `api/api_schedule.php` returns class capacities for the currently filtered schedule (`js/schedule_live.js`, refreshed every 30 s); `api/api_notifications.php` lists unread notifications (`js/notifications.js`, polled every 30 s, `mark_read` requires CSRF); `api/api_admin.php` powers the admin dashboard (`js/admin.js`) with `list_users` / `list_classes` / `list_equipment` (GET) and `save_user` / `toggle_user_status` / `save_class` / `delete_class` / `save_equipment` / `delete_equipment` (POST, admin session + CSRF token required, sent as the `X-CSRF-Token` header or form field).

## Security notes

- Passwords are stored with `password_hash` (`PASSWORD_DEFAULT`) and verified with `password_verify`; registration requires at least 8 characters.
- All database access uses PDO prepared statements; output is escaped with `htmlspecialchars` (via `e()` in `utils/security.php`).
- Forms carry a per-session CSRF token (`verify_csrf`); the admin API also accepts it via the `X-CSRF-Token` header.
- Session cookies are `HttpOnly` and `SameSite=Strict`, and the session id is regenerated every 30 minutes.
- Login attempts are rate-limited to 10 per 5 minutes per IP (`login_attempts` table).
- Profile photo uploads are validated by MIME type / extension before being stored under `content/uploads/avatars/`.

## Database

`database/gym.db` (SQLite) contains 12 tables: `User`, `trainers`, `admins`, `classes`, `class_enrollments`, `equipment`, `reviews`, `membership_plans`, `user_memberships`, `class_waitlist`, `notifications`, and `login_attempts`. The connection is opened in `database/db.php` with exceptions enabled, associative fetches by default, and foreign-key enforcement on.

## Notes and known limitations

- `database/gym.db`, uploaded avatars under `content/uploads/avatars/`, and a `.DS_Store` file are tracked in git, so the committed snapshot may contain local development data beyond the SQL seeds. Rebuild from the scripts (above) for a clean database.
- `database/schedule.sql` and `database/classes.sql` both seed the `classes` table; run them in the documented order, as `classes.sql` drops and recreates the table.
- `database/migrate_security_notifications.sql` re-creates the membership/waitlist tables with `IF NOT EXISTS` and re-seeds the plans with `INSERT OR IGNORE`, so it is safe to run after `migrate_memberships_waitlist.sql`.
- The per-plan class limit is enforced against the user's total enrollment count, not a calendar-week window.
- The session cookie is issued with `secure = false`, which is suitable for local development over HTTP but should be changed for any HTTPS deployment.
- There are no automated tests and no dependency/build tooling; verification is manual, through the pages and APIs above.

## License

No license has been specified for this repository (there is no `LICENSE` file). This is an academic project for the FEUP LTW course, group `ltw10g03`.
