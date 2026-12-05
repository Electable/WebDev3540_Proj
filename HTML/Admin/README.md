# Admin: platform management pages

Owner: Moses. Open `controller_admin.php?cmd=<Name>`. Only a signed-in Admin can enter (checked by `Connect/auth_check.php`).
Admins have their OWN sign-in page: `Admin/login.php` (not linked anywhere on the public site; bookmark it).
Demo login: mia@untitled.test / EventHub123!   After sign-in an Admin lands on Overview.
The public sign-in page refuses Admin accounts, and `login.php` refuses everyone who is not an Admin. 5 wrong tries lock the browser session for 5 minutes.

Every file starts with an "ADDED by Moses ... WHY ..." comment, and each `case` in the controller has one too.

## Pages (cmd) and what they do

| cmd | View | What the admin does |
|---|---|---|
| Overview | view_overview.php | Totals, live events, top events, new reports, latest audit rows |
| Events, EventAction | view_events.php | Filter events, Unpublish or Cancel one |
| Approvals, Decide | view_approvals.php | Approve or Reject old Pending events (a reason is needed to reject) |
| Orders, Refund | view_orders.php | Search orders, refund one (seats become free again) |
| Users, UserDetail, SetUserStatus | view_users.php, view_user_detail.php | Find a user, set Active / Flagged / Suspended with a reason |
| Reports, AddReport, SetReport | view_reports.php | Complaints about users: add, open, close |
| Payouts, CreatePayout, SetPayout, VerifyBank | view_payouts.php | Pay organisers after an event; money is released only when the bank is verified |
| Landing, SaveLanding | view_landing.php | Edit the public landing page texts and organiser picture |
| Settings, SaveSettings, AddSetting | view_settings.php | Platform settings (for example the session timeout) |
| Audit | view_audit.php | Search the log of every change |

## Files

```
Admin/
  login.php              Admin-only sign-in page (reuses the team's session code in Accts/config.php)
  controller_admin.php   Front controller: checks login, reads ?cmd=, asks the models, includes a view
  model_payouts.php      SQL for payouts
  model_reports.php      SQL for reports
  model_settings.php     SQL for admin_settings
  model_audit.php        SQL for audit_log (read only; rows are written by writeAudit() in Connect/helpers.php)
  view_top.php           Page frame: sidebar and top bar
  view_bottom.php        Closes the frame and loads the pop-ups
  view_*.php             One page each (table above)
```

Shared SQL (events, orders, users, approvals, landing) comes from `Connect/models/`. Style: `Styles/eventhub_admin_organiser.css`.

## How a page is built

Controller (`?cmd=`) -> model (SQL, prepared statements) -> view (HTML, every printed value goes through `h()`).
Actions that change data use POST, write a row to `audit_log`, then redirect back with a message.
