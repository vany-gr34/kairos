# Kairos — Personal Planning & Goal Tracking

A calm, journal-inspired life planner built with vanilla PHP 8+, MySQL, HTML, CSS, and JavaScript. No frameworks.

## Setup (XAMPP)

1. Copy the entire `kairos/` folder into `htdocs/` so the path is:
   ```
   xampp/htdocs/kairos/
   ```
2. Start Apache and MySQL from the XAMPP control panel.
3. Import the database:
   - Open phpMyAdmin → click **Import** → choose `database/kairos.sql` → Go.
   - This creates the `kairos` database and all tables.
4. If your MySQL root password is not empty, edit `includes/db.php` and set `$DB_PASS`.
5. Open: `http://localhost/kairos/`

## First use

- Visit `http://localhost/kairos/register.php` to create your account.
- You'll be redirected to the dashboard.

## Features

- **Auth**: registration, login, logout, sessions, password hashing (bcrypt), CSRF tokens, prepared statements.
- **Tasks**: create / edit / delete / mark complete, filter by category & priority, search.
- **Goals**: long-term goals with progress bars and circular indicators.
- **Smart linking**: tasks can contribute to a goal — completing the task auto-updates goal progress.
- **Calendar**: monthly view, events, task-deadline overlays.
- **Weekly planner**: 7-day editable board.
- **Notes / Journal**: create, edit, delete, search.
- **Analytics**: 7-day chart (pure JS/CSS), category breakdown, goal progress, productivity score.
- **Dark mode**: toggle in the top bar (persists via cookie).
- **Responsive**: stacks vertically on mobile.

## Structure

```
kairos/
├── assets/css/style.css
├── assets/js/app.js
├── includes/{db,auth,header,footer}.php
├── pages/{dashboard,tasks,goals,calendar,planner,notes,analytics}.php
├── database/kairos.sql
├── index.php
├── login.php
├── register.php
└── logout.php
```

## Security notes

- All SQL uses prepared statements.
- Passwords stored with `password_hash` (bcrypt).
- Output escaped via `e()` helper.
- CSRF token enforced on every POST.
- Session-protected pages call `require_login()`.

## Design

- Background `#F8F7F2`, primary green `#A7C7B7`, soft pink `#E8D5C4`, text `#444`, borders `#DDD8C9`.
- Playfair Display for headings, Inter for body (loaded from Google Fonts).
- 16px card radius, soft shadows, calm spacious layout.

Enjoy Kairos ✿
