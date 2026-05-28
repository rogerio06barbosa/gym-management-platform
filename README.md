# ltw-project-ltw10g03

## Features

**All users:**
- [x] Register a new account.
- [x] Log in and out.
- [x] Edit their profile, including name, username, password, and profile photo.

**Members:**
- [x] Browse the schedule of available fitness classes, filtering by type, trainer, day, or time.
- [x] Enroll in and cancel enrollment from upcoming classes, subject to capacity limits.
- [x] View trainer profiles, including their specializations and the classes they teach.
- [x] Check the current availability of equipment in the main training area.
- [x] Leave ratings and reviews for classes they have attended.

**Trainers:**
- [x] Manage their public profile, including bio, specializations, and certifications.
- [x] View the roster of members enrolled in their classes.
- [x] Track and manage their assigned class schedule.

**Admins:**
- [x] Manage members and trainers (create, update, and deactivate accounts).
- [x] Manage the class catalog (create, edit, and remove classes) and assign trainers to them.
- [x] Manage equipment in the main training area (add, update availability status, and remove items).
- [x] Elevate a user to admin status.
- [x] Oversee and ensure the smooth operation of the entire system.

**Extra:**
- [x] Membership plans (Free / Basic / Premium) with upgrade/downgrade support.
- [x] Class waitlist — auto-enrolled when a spot opens, with in-app notification.
- [x] In-app notification system with Ajax polling (enrollments, cancellations, waitlist updates).

## Running

```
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
php php/setup_trainer_users.php
php php/setup_admin_users.php
php -S localhost:9000
```

## Credentials

- goncalo@apexgym.com / trainer123 (Trainer)
- rogerio@apexgym.com / trainer123 (Trainer)
- joao@apexgym.com / trainer123 (Trainer)
- jcl@apexgym.com / trainer123 (Admin)
- admin@apexgym.com / admin123 (Admin) 
- *(register a new account for Member)*