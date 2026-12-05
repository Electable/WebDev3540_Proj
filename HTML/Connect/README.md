# Connect: shared PHP for Public, Organiser and Admin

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

en (HTTP 403). If you add a new form to a protected page you do nothing extra; if you post from JavaScript, send `eh_csrf` with the data.
