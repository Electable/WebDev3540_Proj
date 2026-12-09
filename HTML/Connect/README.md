# Connect: shared PHP for Public, Organiser and Admin

Owner: Moses. The customer pages that use it (`Public/`, the booking pipeline) are owned by Sasha.

Owner: Moses. Nothing here belongs to Accts or Ticket. Every file is a "must have": the three sections stop working without it.

```
Connect/
  db.php            The one MySQL connection (database `eventhub`). Gives the variable $conn.
  auth_check.php    Guard at the top of protected pages: signed in? right user type? session idle too long? account suspended?
                    Not signed in sends the visitor to Accts/eventhub_signIn.php (Admin pages: Admin/login.php).
  helpers.php       h() (escape text), money(), rows() / one() / run() (prepared statements), nextId(), writeAudit(), cover pictures.
  logout.php        Ends the session and returns to the landing page.
  models/           SQL only, one file per table group (see below).
  views/            Two small pop-ups shared by every page.
  sql/              eventhub_full.sql: the one merged database script.
```

## models/

| File | Table(s) | Used by |
|---|---|---|
| model_events.php | events | Organiser, Admin, Public |
| model_tickets.php | ticket_types | Organiser, Admin |
| model_orders.php | orders (buy, refund) | Public, Organiser, Admin |
| model_seats.php | seats | Public, Organiser |
| model_users.php | users | Organiser, Admin |
| model_approvals.php | event_approvals | Organiser, Admin |
| model_speakers.php | event_speakers + speaker photos | Organiser, Public |
| model_landing.php | landing texts and picture (in admin_settings) | Admin, Public |

## views/

- `view_notice.php`: green tick / red X pop-up that reports the result of an action.
- `view_confirm.php`: "Are you sure?" box before a risky action (Refund, Suspend, Cancel).

## How to use it from a page

```php
$need_type = "Organiser";                       // or "Admin" or "Customer"
require_once "../Connect/auth_check.php";       // stops here if the visitor is not allowed
require_once "../Connect/db.php";               // $conn
require_once "../Connect/helpers.php";
require_once "../Connect/models/model_events.php";
```

Session keys (set at sign-in by `Accts/config.php`): `$_SESSION["user_id"]`, `["user_type"]`, `["name"]`, `["last"]` (time of last click).
Cookies: `PHPSESSID` and `eventhub_tab` (last tab on Organiser My Events).

## Rules

Only PHP, HTML, CSS, JavaScript and SQL. Every query that uses input is a prepared statement. Models contain SQL only, never HTML.

## session.php (multiple sign-ins at once)
Each role has its own session cookie (`eh_admin`, `eh_organiser`, `eh_customer`, `eh_guest`), so one browser can be an Admin in one tab and a Customer or Organiser in another. Pages call `eh_session("Admin" | "Organiser" | "Customer" | "Guest" | "Public" | "Auto")` instead of `session_start()`. `auth_check.php` does this for you from `$need_type`. Sign out with `Connect/logout.php?r=Admin` (or Organiser / Customer): it ends only that role's sign-in. Admins never see the public landing page: it sends them to the Admin Overview, and signing out returns them to `Admin/login.php`.

## Anti-forgery token (CSRF)
`eh_csrf()` (session.php) makes one secret token per sign-in. `views/view_csrf.php` is included at the bottom of every Admin, Organiser and Customer page and adds the token as a hidden field to every POST form. `auth_check.php` rejects any POST without the right token (HTTP 403). If you add a new form to a protected page you do nothing extra; if you post from JavaScript, send `eh_csrf` with the data.

## Seat booking safety (Topic 10)
`bookSeats()` in `models/model_seats.php` is used by Sasha's checkout. Moses added: SERIALIZABLE isolation for the booking transaction, `SELECT ... FOR UPDATE` on the ticket type and the chosen seats, a 5 second lock wait, consistent lock order, and a clean "try again" on deadlock or timeout.
