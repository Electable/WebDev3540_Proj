# Public: customer pages

Owner: Moses. Open `controller_public.php?cmd=<Name>`. Anyone can browse events; Seats, Checkout, Confirmation and My tickets need a
signed-in Customer (`Connect/auth_check.php` with `$need_type = "Customer"`).
Demo login: ava.martin@mail.test / EventHub123!   After sign-in a Customer lands on Events.

The home page itself is the Accts landing page (`Accts/eventhub_landing.php`); `cmd=Home` just forwards there.

## Pages (cmd) and what they do

| cmd | View | What the customer does |
|---|---|---|
| Events | view_events.php | Browse and filter published events |
| Event | view_event.php | One event: banner, about, line-up, ticket types |
| Seats | view_seats.php | Pick seats on the seat map |
| Checkout, PlaceOrder | view_checkout.php | Review and pay (creates the order, books the seats) |
| Confirmation | view_done.php | Order confirmation |
| MyTickets | view_tickets.php | Orders and tickets of the signed-in customer |

## Files

```
Public/
  controller_public.php   Front controller: reads ?cmd=, locks the customer-only pages, asks the models, includes a view
  model_public.php        SQL for the event list and event page (read only)
  view_top.php            Page frame: nav changes by role (guest, customer, organiser, admin)
  view_bottom.php         Footer and pop-up
  view_*.php              One page each (table above)
```

Shared SQL (events, orders, seats, speakers, landing) comes from `Connect/models/`. Style: `Styles/eventhub_public.css`.

## Good to know

- Only events that are Published and not yet past are listed. City is the text after the last comma in the venue (for example "Pacific Coliseum, Vancouver").
- A refund (Admin) frees the seats again, so they show as available on the seat map.
