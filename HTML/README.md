# EventHub: Events and Ticketing Engine

COMP 3540, Thompson Rivers University. PHP + MySQL on XAMPP. No frameworks, no libraries.

## Quick start

1. Install XAMPP and start **Apache** and **MySQL**.
2. Copy the project into `C:\xampp\htdocs\`.
3. In phpMyAdmin, import `Connect/sql/eventhub_full.sql`. It creates the database `eventhub` and every table.
4. If MySQL is not `root` with no password, edit `Connect/db.php` (customer and account pages read `Accts/config.php`).
5. Open `Accts/eventhub_landing.php` (the public home page). The sample rows and passwords are already in the SQL file.

Demo accounts (password `EventHub123!`):

| Role | Sign in with |
|---|---|
| Admin | mia@untitled.test (sign in at `Admin/login.php`, not the public sign-in page) |
| Organiser | hello@kamloopslive.test, team@riversidearts.test, info@northshore.test |
| Customer | ava.martin@mail.test, liam.chen@mail.test, sofia.rossi@mail.test |

## How a visit flows

- **Guests** see the landing page (`Accts/eventhub_landing.php`): events, how to book, for organisers, Create Account, Sign in.
- **Signing in or signing up** sends each person straight to their own zone, not the landing page (`role_home()` in `Accts/config.php`):

| Role | Lands on | Nav bar |
|---|---|---|
| Customer | `Public/controller_public.php?cmd=Events` | Events, My tickets |
| Organiser | `Organiser/controller_organiser.php?cmd=MyEvents` | My Events, Create event, Dashboard, Ticket types, Seats |
| Admin | `Admin/controller_admin.php?cmd=Overview` (after signing in at `Admin/login.php`) | Overview, Events, Orders, Users, Payouts, Reports, Settings, Audit log |

- **Signing out** returns to the landing page with the guest nav.
- A `?next=` link (for example from a ticket page) takes priority after sign-in.

## Who owns what

| Area | Owner |
|---|---|
| Customer booking pipeline: browse events, event page, choose seats, checkout and pay, confirmation, My tickets (`Public/`, and the `Ticket/` prototype) | **Sasha** |
| Organiser pages, Admin pages, shared backend and database script (`Organiser/`, `Admin/`, `Connect/`) | **Moses** |
| Accounts: landing, sign in, sign up, profile, password reset (`Accts/`) | Teammate (Kieran) |

Moses's edits inside other people's files are marked `CHANGED by Moses` in the code.

## Folder map (each of Connect, Public, Organiser and Admin has its own README.md)

```
HTML/
  Accts/        Accounts: landing, sign in, sign up, profile, password reset, config.php, logout     (teammate)
  Ticket/       Customer ticketing prototype                                                       (Sasha)
  Public/       Customer pages: events, event page, seats, checkout, confirmation, my tickets      (Sasha)
  Organiser/    Organiser pages: my events, create event, dashboard, ticket types, seats, profile   (Moses)
  Admin/        Admin pages: overview, events, orders, users, payouts, reports, settings, audit      (Moses)
  Connect/      Shared PHP used by Public, Organiser and Admin                                      (Moses)
    models/       SQL only: events, tickets, orders, seats, users, approvals, speakers, landing
    views/        Shared pop-ups (notice, confirm) and view_csrf.php (adds the anti-forgery token to every form)
    sql/          eventhub_full.sql: the ONE merged database script (teammate's SQL as comments, then Moses's by group)
  Styles/       eventhub_public.css (customer pages) and eventhub_admin_organiser.css (Organiser + Admin)
  Images/       auth/ (sign in and sign up art), events/ (EV###.jpg covers), speakers/ (SP###.jpg),
                reviews/ (review photos), organiser/ (create event picture), landing/ (uploaded by Admin + nyc-skyline.svg, the
                moving hero skyline), brand/ (logo-full.svg, logo-full-light.svg, logo-mark.svg)
```

## Code pattern (MVC through `?cmd=`)

Each of Public, Organiser and Admin has one **controller** (`controller_*.php`). It checks the session, reads `?cmd=`,
asks the **models** (SQL only, prepared statements) for data, then includes a **view** (HTML with small PHP loops, every
printed value goes through `h()`). Actions that change data use POST and then redirect with a message.

- `Connect/auth_check.php`: not signed in goes to the Accts sign-in page; login required, right user type, idle timeout (15 minutes by default, changed in Admin Settings).
- `Connect/helpers.php`: `h()`, `rows()`, `one()`, `run()`, `nextId()`, `writeAudit()`, cover picture helpers.
- Every Admin and Organiser action that changes data writes a row to `audit_log`.
- Cookies: `PHPSESSID`, `eventhub_last_section`, `eventhub_tab`.

## Comment convention

Moses's work is marked in the code so it is easy to tell from the teammates' files:

- `ADDED by Moses: ... WHY: ...` for something new (every Admin file starts with one, and each Admin `case` has one).
- `CHANGED by Moses: ...` for a change made inside a teammate's file (for example the sign-in redirect in `Accts/config.php`).

The step-by-step development log is kept outside the project folder (see below).

## Database (`eventhub`, 15 tables)

Shared with Accts: `users`, `customers`, `event_organizers`, `password_resets`. Events side: `events`, `ticket_types`, `seats`,
`orders`, `event_speakers`. Admin side: `event_approvals`, `payouts`, `reports`, `audit_log`, `admin_settings`, `organiser_preferences`.
Every table has a text primary key, `record_datetime` and `created_by`. Pages per table: users (sign in, Admin Users, Organiser Profile), events (Organiser, Public, Admin Events), ticket_types (Organiser Ticket types, Public checkout), orders (Public, Admin Orders), event_approvals / payouts / reports / audit_log / admin_settings / organiser_preferences (Admin and Organiser pages).

## How it was developed

In the order it happened: the Phase 2 HTML pages were studied, the database was designed and exported from phpMyAdmin, the shared PHP in
`Connect` was written, then the Organiser and Admin sections (the customer booking pipeline in `Public` is Sasha's), each tested in the browser on XAMPP. The Accts landing, sign-in and sign-up
pages were then connected to the same database and given a consistent look (Gloock headings, Inter body, coral buttons). The full dated log is
kept outside this folder in `_old-personal/WebDev3540_Moses-notes/`.

## Tools and languages

PHP 8 (procedural mysqli and PDO for Accts, prepared statements, sessions, cookies), MySQL / MariaDB, HTML, CSS, JavaScript (menus, pop-ups, carousels).
XAMPP, phpMyAdmin and a browser. No frameworks or libraries.

## Signing in as several roles at once
Admin, Organiser and Customer sign-ins use separate session cookies, so you can be signed in as all three in different tabs of one browser. Details: `Connect/README.md` (session.php).
