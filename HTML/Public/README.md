# Public: customer pages

Owner: **Sasha** (teammate). This folder is the whole customer booking pipeline: the signed-in customer browses events, opens one,
chooses seats, checks out and pays, gets the confirmation, and finds the ticket under My tickets. Moses only made small edits inside it
for the shared sign-in, the logo and the security token; each is marked `CHANGED by Moses` in the code.

Open `controller_public.php?cmd=<Name>`. Anyone can browse events; Seats, Checkout, Confirmation and My tickets need a
signed-in Customer (`Connect/auth_check.php` with `$need_type = "Customer"`).
Demo login: ava.martin@mail.test / EventHub123!   After sign-in a Customer lands on Events.

The home page itself is the Accts landing page (`Accts/eventhub_landing.php`); `cmd=Home` just forwards there.

## The pipeline, step by step (owner: Sasha)

```
Events  ->  Event  ->  Seats  ->  Checkout  ->  Payment  ->  Confirmation  ->  MyTickets
browse      one event   pick seats   your details   card form    ticket + receipt   all my tickets
```

The shared pieces it relies on (database, orders, seats, sign-in check) live in `Connect/` (Moses) and `Accts/` (teammate).

## Pages (cmd) and what they do

| cmd | View | What the customer does |
|---|---|---|
| Events | view_events.php | Browse and filter published events |
| Event | view_event.php | One event: banner, about, line-up, ticket types |
| Seats | view_seats.php | Pick seats on the seat map (as many columns as the organiser chose) |
| Checkout | view_checkout.php | Check details, review the order, agree to the terms |
| Payment, PlaceOrder | view_payment.php | Enter card details (demo), pay: this creates the order and books the seats |
| Confirmation | view_done.php | Payment successful, ticket card with seats, venue, order number |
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

## The payment step (demo)

Added by Moses at the team's request so the workflow feels complete: after Checkout the customer sees a card form (name, card number, expiry, security code). `cardProblem()` in `model_public.php` only checks that the details *look* right (card number passes the Luhn check, expiry in the future, 3 or 4 digit code). **Nothing is charged and no card detail is ever saved, logged or sent anywhere**; only the last 4 digits are shown once on the confirmation page (kept in the session for that one page view). The confirmation page then shows the success message and a ticket card (event, date, venue, ticket type, seats, holder, order number, total). Test card: `4242 4242 4242 4242`, any future expiry, any 3 digit code.

## Seat booking and concurrency

Placing an order calls `bookSeats()` (`Connect/models/model_seats.php`): one SERIALIZABLE transaction with `SELECT ... FOR UPDATE` row locks and a short lock timeout, so two customers can never get the same seat. The safeguards were added by Moses; the checkout pages are Sasha's.

## Good to know

- Only events that are Published and not yet past are listed. City is the text after the last comma in the venue (for example "Pacific Coliseum, Vancouver").
- A refund (Admin) frees the seats again, so they show as available on the seat map.
