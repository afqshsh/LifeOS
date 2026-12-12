# LifeOS

LifeOS is a private productivity app built with PHP, MySQL, HTML, CSS, and vanilla JavaScript.

## Phase 1: local setup

### Requirements

- XAMPP with PHP 8.1+ and MySQL/MariaDB
- A MySQL database named `lifeos`

### Create the database

In phpMyAdmin, create a database using the `utf8mb4` character set and `utf8mb4_unicode_ci` collation. Select that database, then import the numbered files in `database/migrations/` in order, once each. The configured local database has migrations through `009_task_recurrence.sql` applied. For a fresh database, import all numbered migrations once, in numerical order.

### Configure the database connection

Copy `config/config.example.php` to `config/local.php` and set the database username and password for your local MySQL installation. `config/local.php` is intentionally excluded from version control.

### Start the local development server

From PowerShell:

```powershell
Set-Location C:\xampp\htdocs\LifeOS
& C:\xampp\php\php.exe -S 127.0.0.1:8000 -t public public\router.php
```

Open `http://127.0.0.1:8000/setup` to create the first account. Initial setup is available only from the same computer and is permanently disabled after the first account is created. Then sign in at `http://127.0.0.1:8000/login`.

With the default XAMPP `htdocs` setup, open `http://localhost/LifeOS/`; the project root redirects to `public/`, which rewrites feature URLs through `public/.htaccess`. The root also disables directory listings and blocks access to private project folders. Alternatively, configure an Apache virtual host whose document root is the project's `public` directory. Do not expose the project root.

## Project layout

- `app/` contains PHP controllers, support code, and page templates.
- `config/` contains the example configuration and the local, untracked database configuration.
- `database/migrations/` contains versioned SQL schema changes.
- `public/` is the only web-accessible directory and holds the front controller and static assets.
- `storage/logs/` holds application error logs and must be writable by PHP.

## Current features

- Private account setup, sign-in, and sign-out.
- Public LifeOS introduction page with links to sign-in and local first-run account setup.
- Responsive dashboard with open-task count, tasks due today, and upcoming deadlines.
- Task creation, editing, completion/reopening, deletion, search, priority, category, due date, and Open/Today/Upcoming/Completed views.
- Daily, weekly, and monthly recurring tasks that create their next occurrence when completed.
- Global search across tasks, calendar events, learning goals, career opportunities, and finance records.
- General task categories: Work, Student, Internship, Business, Personal, Finance, and Other.
- Calendar month, week, and day views with event creation, editing, deletion, all-day dates, task links, and automatic browser time-zone detection.
- Learning goals with skill/subject, target date, manually tracked progress, completion status, session logs, and study-time summaries.
- Work and internship opportunity tracking with application stages, follow-up dates, links, notes, search, and dashboard summaries.
- Finance transaction tracking for income and expenses, with categories, monthly totals, search, a saved main currency, and an optional converter using daily reference rates. Changing the main currency does not convert existing amounts.
- Monthly reports combining task activity, learning sessions, applications submitted, income, expenses, and spending categories.
- Account settings for updating profile details, time zone, and password.
- JSON backup downloads that exclude password hashes and session data.
- Optional browser notifications for tasks due today and events starting within 15 minutes while LifeOS is open. Notifications require browser permission and do not run while the app is closed.
- Installable PWA support with a static offline fallback. Authenticated pages and private records are never cached.
- Light and dark appearance themes saved per account.
- Collapsible mobile navigation and a hideable laptop sidebar.

Tasks, events, learning records, career opportunities, and finance transactions are private to the signed-in user. Reports use only the signed-in user's records. Write actions include ownership checks and CSRF validation.
