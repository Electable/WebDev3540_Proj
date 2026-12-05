# Organiser: event management pages

Owner: Moses. Open `controller_organiser.php?cmd=<Name>`. Only a signed-in Organiser can enter (`Connect/auth_check.php`).
Demo login: hello@kamloopslive.test / EventHub123!   After sign-in an Organiser lands on My Events.

## Pages (cmd) and what they do

| cmd | View | What the organiser does |
|---|---|---|
| MyEvents | view_my_events.php | List own events by tab (All / Live / Draft ...); the last tab is remembered in the cookie `eventhub_tab` |
| CreateEvent, SaveEvent, SubmitEvent | view_event_form.php | Create or edit an event (basics, date and venue, cover picture, page design, speakers), then publish it |
| CancelEvent | (action) | Cancel an event; it leaves the list but stays in the database for orders and refunds |
| Dashboard | view_dashboard.php | Sales numbers, sales by ticket type, recent orders |
| TicketTypes, SaveTier, ToggleTier, DeleteTier | view_ticket_types.php | Add, edit, hide or delete ticket tiers |
| Seats | view_seats.php | See which seats of an event are taken |
| Profile, SaveProfile | view_profile.php | Edit organisation details |
| Settings, SavePrefs, SavePassword | view_settings.php | Email notifications, time zone, default category, change password |

## Files

```
Organiser/
  controller_organiser.php   Front controller: checks login, reads ?cmd=, asks the models, includes a view
  model_prefs.php            SQL for organiser_preferences
  view_top.php               Page frame: top bar and menu (My Events, Create event, Dashboard, Ticket types, Seats)
  view_bottom.php            Closes the frame and loads the pop-ups
  view_*.php                 One page each (table above)
```

Shared SQL (events, tickets, orders, seats, users, speakers, approvals) comes from `Connect/models/`. Style: `Styles/eventhub_admin_organiser.css`.

## Good to know

- Events publish straight away (no admin approval); an admin can still Unpublish or Cancel one later.
- Cover pictures are files named after the event id (`Images/events/EV101.jpg`); speaker photos use `Images/speakers/SP001.jpg`.
- Every change writes a row to `audit_log`.
