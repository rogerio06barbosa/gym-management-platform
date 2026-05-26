# Apex Gym — Management Platform

A gym management web platform built for the LTW 2026 course project.  
Members can browse and enroll in fitness classes, check equipment availability, and book personal trainers. Trainers manage their schedule and class rosters. Admins oversee the full platform.

---

## How to Run

```bash
git clone https://github.com/FEUP-LTW-2026/ltw-project-ltw10g03.git
cd ltw-project-ltw10g03
php -S localhost:9000
```

Then open [http://localhost:9000](http://localhost:9000) in your browser.

---

## Database Setup

Run once to create and seed the database:

```bash
sqlite3 database/gym.db < database/users.sql
sqlite3 database/gym.db < database/trainers.sql
sqlite3 database/gym.db < database/schedule.sql
sqlite3 database/gym.db < database/equipment.sql
sqlite3 database/gym.db < database/migrate_add_trainers.sql
sqlite3 database/gym.db < database/migrate_reviews.sql
sqlite3 database/gym.db < database/migrate_security_notifications.sql
```

To link trainer accounts:

```bash
php database/setup_trainer_users.php
```

---

## Project Structure

```
index.php                   ← Homepage (hero, stats, upcoming classes, trainers)
│
├── pages/                  ← All user-facing PHP pages
│   ├── schedule.php        ← Browse and filter fitness classes
│   ├── trainers.php        ← Trainer listing
│   ├── trainer.php         ← Individual trainer public profile
│   ├── equipment.php       ← Equipment availability
│   ├── profile.php         ← User profile (view)
│   ├── profile_edit.php    ← User profile (edit name, password, photo)
│   ├── membership.php      ← Membership plan selection
│   ├── review.php          ← Leave/edit a class review
│   ├── login.php           ← Login form
│   ├── register.php        ← Registration form
│   ├── trainer_dashboard.php   ← Trainer hub (stats, schedule)
│   ├── trainer_edit.php        ← Trainer edits public bio/specialization
│   └── trainer_roster.php      ← Trainer views enrolled members
│
├── actions/                ← POST-only handlers (no HTML output)
│   ├── enroll.php          ← Enroll, cancel, join/leave waitlist
│   ├── logout.php          ← Destroy session and redirect
│   └── membership.php      ← Subscribe or change membership plan
│
├── api/                    ← JSON endpoints for Ajax
│   ├── api_notifications.php   ← List, count, mark-read notifications
│   └── api_schedule.php        ← Live class enrollment counts
│
├── database/               ← All database-related files
│   ├── gym.db              ← SQLite database file
│   ├── users.sql           ← User table schema + seed
│   ├── trainers.sql        ← Trainers table schema + seed
│   ├── schedule.sql        ← Classes + enrollments schema + seed
│   ├── equipment.sql       ← Equipment schema + seed
│   ├── migrate_add_trainers.sql        ← Adds trainer_id to classes
│   ├── migrate_reviews.sql             ← Creates reviews table
│   ├── migrate_security_notifications.sql ← Creates notifications, login_attempts, membership tables
│   ├── setup_trainer_users.php         ← Links trainers to user accounts
│   └── db.php              ← PDO connection (required by all pages)
│
├── templates/              ← Reusable PHP render functions
│   ├── nav.php             ← render_nav(session, active, basePath)
│   ├── footer.php          ← render_footer(basePath)
│   └── toasts.php          ← render_toasts(session)
│
├── utils/                  ← Shared utility classes
│   ├── session.php         ← Session class (login, CSRF, flash messages)
│   ├── security.php        ← sanitize_*(), rate limiting, notify(), verify_csrf()
│   └── users.php           ← User class (getUser, registerUser, updateProfile, etc.)
│
├── css/                    ← Modular stylesheets
│   ├── base.css            ← CSS variables, reset, typography
│   ├── nav.css             ← Navigation bar
│   ├── footer.css          ← Footer
│   ├── buttons.css         ← All button variants
│   ├── forms.css           ← Forms, inputs, toasts, error messages
│   ├── cards.css           ← Class cards, trainer cards, equipment cards
│   ├── classes.css         ← Classes section layout
│   ├── tag.css             ← Category tags (YOGA, HIIT, etc.)
│   ├── filter.css          ← Filter dropdowns
│   ├── hero.css            ← Homepage hero section
│   ├── stats.css           ← Statistics bar
│   ├── badge.css           ← Top badge component
│   ├── profile.css         ← Profile page layout and review form
│   ├── trainers.css        ← Trainer list, trainer public profile
│   ├── trainer_dashboard.css   ← Trainer dashboard, roster, edit form
│   ├── membership.css      ← Membership plans grid
│   ├── notifications.css   ← Notification bell and dropdown
│   ├── rating.css          ← Star rating colors
│   ├── menu.css            ← Links menu component
│   └── responsive.css      ← Media queries for mobile
│
├── javascript/             ← Client-side scripts
│   ├── notifications.js    ← Ajax notification bell (polls every 30s)
│   ├── schedule_live.js    ← Ajax live enrollment count updates
│   └── password.js         ← Show/hide password toggle
│
└── content/                ← Static assets
    └── images/             ← Class photos, equipment images, logo, icons
        └── uploads/
            └── avatars/    ← User-uploaded profile photos
```

---

## Features Implemented

### Base Requirements
- **Register / Login / Logout** — secure session management, CSRF protection, rate limiting
- **Edit Profile** — name, username, password, profile photo (resized via GD)
- **Browse classes** — filter by category, trainer, day, time of day
- **Enroll / Cancel** — capacity limits enforced with transactions
- **Trainer profiles** — bio, specializations, certifications, classes taught
- **Equipment availability** — filterable by status

### Extra Requirements
- **Membership Plans** — Free / Basic / Premium tiers
- **Class Waitlist** — auto-promoted when a spot opens; notification sent
- **Notification System** — in-app bell with Ajax polling (enroll, cancel, waitlist, promotion)
- **Ratings & Reviews** — members rate classes they attended (1–5 stars + comment)
- **Trainer Dashboard** — stats, schedule, roster view, public profile editor

### Security
- SQL injection → PDO prepared statements throughout
- XSS → `htmlspecialchars()` on all output; `sanitize_*()` helpers on all input
- CSRF → tokens generated per session, verified on every POST
- Password storage → `password_hash()` with PASSWORD_DEFAULT (bcrypt)
- Session fixation → `session_regenerate_id()` on login and periodically
- Cookie security → `HttpOnly`, `SameSite: Strict`
- Brute force → rate limiting on login (10 attempts per 5 min per IP)

### Ajax / JavaScript
- Live schedule updates (enrollment counts refresh every 60s)
- Notification dropdown polls every 30s without page reload
- Show/hide password toggle on login and register forms
- Live bio character counter on trainer edit page

---

## Test Accounts

| Role    | Email                      | Password     |
|---------|----------------------------|--------------|
| Trainer | goncalo@apexgym.com        | trainer123   |
| Trainer | rogerio@apexgym.com        | trainer123   |
| Trainer | joao@apexgym.com           | trainer123   |
| Admin | jcl@apexgym.com            | trainer123   |
| Member  | *(register a new account)* | *(your choice)* |

---

## Group

| Name | Student ID |
|------|-----------|
| ... | ... |
| ... | ... |
| ... | ... |