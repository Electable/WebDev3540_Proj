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

## Project requirements (Part 3) and where each one is met

| Requirement | Where |
|---|---|
| Database with tables and correct data types | MySQL database `eventhub`, script `Connect/sql/eventhub_full.sql`, every column and type listed in `Connect/sql/DATABASE.md` |
| 10 tables, including `users` and `admin_settings` | 15 tables (list below) |
| Every record has a unique ID, record date/time and created by | Every table has a unique primary key, `record_datetime` and `created_by` |
| Every table linked to the web pages | Table-by-table list below |
| Session control and cookies | One session per role (`Connect/session.php`), idle time-out from `admin_settings` (`Connect/auth_check.php`), anti-forgery token on forms, cookies for the session, the last role used and the Organiser's chosen tab |

## Database structure (`eventhub`, 15 tables)

Full column list with data types: `Connect/sql/DATABASE.md`. Each table has a unique ID as primary key (text such as `EV001`, `O001`; a number for `password_resets`), `record_datetime` and `created_by`.

| Table | What it holds | Pages that use it |
|---|---|---|
| users | Every person: customer, organiser, admin (shared) | Accts sign in, sign up, profile; Admin Users and User detail; Organiser Profile |
| customers | Customer details (billing, purchases) | Accts sign up and profile |
| event_organizers | Organiser business details | Accts sign up and profile |
| password_resets | Password reset requests (hashed token, expiry) | Accts password reset |
| events | Every event | Organiser My events, Create event, Dashboard; Public Events and Event; Admin Events |
| ticket_types | Ticket types and prices per event | Organiser Ticket types; Public Event and Checkout |
| event_speakers | Speakers and headliners | Organiser Create event; Public Event |
| organiser_preferences | Organiser settings | Organiser Settings |
| orders | Ticket orders | Public Checkout, Confirmation, My tickets; Organiser Dashboard; Admin Orders |
| seats | Seat map and booked seats | Public Seats; Organiser Seats |
| event_approvals | Admin decisions on submitted events | Admin Approvals |
| payouts | Money paid out to organisers | Admin Payouts |
| reports | Reports about users and events | Admin Reports, User detail |
| audit_log | Who did what (Admin and Organiser actions such as created event, refund, approval, payout, status change) | Admin Audit log |
| admin_settings | Site settings (time-out, fees and others, shared) | Admin Settings; `Connect/auth_check.php` |

Relationships: orders belong to a customer and a ticket type; ticket types, speakers, seats and approvals belong to an event; events belong to an organiser (a user); payouts belong to an organiser. 28 foreign keys keep this consistent.

## Structure of the webpages

Every section has one controller (`controller_*.php`) that reads `?cmd=`, checks the session, calls the models and includes a view. Pages are `view_*.php` files wrapped by a shared `view_top.php` and `view_bottom.php`.

| Section | Pages (`cmd`) | Who can open it |
|---|---|---|
| Accounts (`Accts/`) | Landing, Sign in, Sign up, Profile, Password reset | Everyone; Profile needs sign-in |
| Customer (`Public/`) | Events, Event, Seats, Checkout, Confirmation, My tickets | Events and Event: everyone; the rest: Customer |
| Organiser (`Organiser/`) | My events, Create event, Dashboard, Ticket types, Seats, Profile, Settings | Organiser |
| Admin (`Admin/`) | Sign in, Overview, Approvals, Events, Orders, Users, User detail, Payouts, Reports, Settings, Audit log | Admin |

The folder map above shows where every file lives, and each section folder has its own README.

## How it was developed

1. **Design first.** The Phase 2 HTML pages were studied and turned into a list of pages per role, then the database was designed: one table per kind of thing, a text ID, `record_datetime` and `created_by` on every table, and foreign keys between them. It was built and tested in phpMyAdmin, then exported to one script.
2. **Shared backend.** `Connect/` was written first: one database connection, small helpers that only use prepared statements, one model file per group of tables (SQL only), and the sign-in check.
3. **Sections.** The Organiser and Admin sections were built on that backend using one pattern: controller (`?cmd=`), models (SQL), views (HTML). The customer booking pipeline in `Public` is Sasha's and the account pages in `Accts` are the other teammate's. All sections share one `users` table and one sign-in.
4. **Connecting everything.** The sign-in sends each person to their own zone, each role gets its own session so Admin, Organiser and Customer can be open in one browser at once, and every form carries an anti-forgery token.
5. **Testing.** Every page, filter, form and button was tested in the browser on XAMPP with seeded accounts for each role, and every PHP file was syntax-checked.
6. **Look.** One look across the site: Gloock headings, Inter body, coral buttons, and the EventHub logo (`Images/brand/`).

## Tools and languages

- **Languages:** PHP 8 (mysqli for Connect, PDO for Accts, prepared statements, sessions and cookies), SQL (MySQL / MariaDB), HTML, CSS, JavaScript (menus, pop-ups, carousels).
- **Tools:** XAMPP (Apache + MySQL), phpMyAdmin, a web browser, Git and GitHub. No frameworks or libraries.

## Required tools and setup to deploy

1. Install **XAMPP** (PHP 8 or newer, Apache, MySQL/MariaDB) and start **Apache** and **MySQL** in the control panel.
2. Copy the project folder into `C:\xampp\htdocs\`.
3. Open **phpMyAdmin** (`http://localhost/phpmyadmin`), choose Import, and import `Connect/sql/eventhub_full.sql`. It creates the database `eventhub`, all 15 tables and the sample data.
4. Check the database login: the defaults are user `root`, no password. If yours differ, change them in `Connect/db.php` and in `Accts/config.php`.
5. Open `http://localhost/<project folder>/HTML/Accts/eventhub_landing.php`. Sign in with the demo accounts at the top of this file (password `EventHub123!`); the Admin signs in at `Admin/login.php`.

## Signing in as several roles at once
Admin, Organiser and Customer sign-ins use separate session cookies, so you can be signed in as all three in different tabs of one browser. Details: `Connect/README.md` (session.php).
