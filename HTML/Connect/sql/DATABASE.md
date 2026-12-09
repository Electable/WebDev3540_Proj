# Database structure (`eventhub`, 15 tables)

Every table has a unique ID (primary key; text such as `EV001`, a number for `password_resets`), `record_datetime` (when the row was made) and `created_by` (the user id who made it). Full script: `eventhub_full.sql`.


## users

Owner: **Kieran (Accounts); Moses added the role and status columns**. Shared by all.

Group: Shared (teammate + Moses). One row for every person: customer, organiser or admin. Holds the sign-in details.

| Column | Type | Notes |
|---|---|---|
| user_id | varchar(10) | primary key, required |
| name | varchar(50) | required |
| email | varchar(60) | required |
| password_hash | varchar(255) | required |
| username | varchar(50) | default NULL |
| phone | varchar(20) | default NULL |
| city | varchar(40) | default NULL |
| profile_img | varchar(255) | default NULL |
| notification_type | enum('Email','Disabled','Order Updates','Promotional Updates','All Updates') | required, default 'Email' |
| user_type | enum('Organiser','Customer','Admin') | required |
| status | enum('Active','Flagged','Suspended') | required, default 'Active' |
| record_datetime | datetime | required, default now |
| created_by | varchar(10) | required |

## customers

Owner: **Kieran**.

Group: Teammate (Accts). Extra details for Customer users: billing address and purchase count.

| Column | Type | Notes |
|---|---|---|
| customer_id | int(11) | primary key, required, auto number |
| user_id | varchar(10) | required, links to users.user_id |
| billing_address | varchar(255) | default NULL |
| postal_code | varchar(20) | default NULL |
| total_purchases | int(11) | required, default 0 |
| record_datetime | datetime | required, default now |
| created_by | varchar(10) | default NULL, links to users.user_id |

## event_organizers

Owner: **Planned for Moses ("Organisers"); the table was created in Kieran's Accts schema**. Used by Accts sign-up and profile.

Group: Teammate (Accts). Extra details for Organiser users: organisation name, business contact, verification state.

| Column | Type | Notes |
|---|---|---|
| organizer_id | int(11) | primary key, required, auto number |
| user_id | varchar(10) | required, links to users.user_id |
| organization_name | varchar(150) | default NULL |
| business_email | varchar(255) | default NULL |
| business_phone | varchar(20) | default NULL |
| description | text | default NULL |
| verification_status | enum('Pending','Verified','Rejected') | required, default 'Pending' |
| record_datetime | datetime | required, default now |
| created_by | varchar(10) | default NULL, links to users.user_id |

## password_resets

Owner: **Kieran**.

Group: Teammate (Accts). Reset-password requests: the emailed token is stored hashed and expires.

| Column | Type | Notes |
|---|---|---|
| reset_id | int(11) | primary key, required, auto number |
| user_id | varchar(10) | required, links to users.user_id |
| token_hash | char(64) | required |
| new_password_hash | varchar(255) | required |
| expires_at | datetime | required |
| used_at | datetime | default NULL |
| record_datetime | datetime | required, default now |
| created_by | varchar(10) | required, default 'system' |

## events

Owner: **Sasha (customer-facing event data); Moses's Organiser pages create and edit rows**. Shared.

Group: Organiser. Every event an organiser creates: title, category, date, venue, capacity, status (Draft, Pending, Published, Rejected, Cancelled), page design (headline, tagline, colours).

| Column | Type | Notes |
|---|---|---|
| event_id | varchar(10) | primary key, required |
| organiser_id | varchar(10) | required, links to users.user_id |
| title | varchar(80) | required |
| headline | varchar(80) | default NULL |
| tagline | varchar(120) | default NULL |
| lineup_title | varchar(60) | default NULL |
| theme_main | char(7) | required, default '#ed626b' |
| theme_dark | char(7) | required, default '#171615' |
| category | varchar(20) | required |
| description | varchar(500) | default NULL |
| event_date | date | required |
| start_time | time | default NULL |
| venue | varchar(80) | default NULL |
| capacity | int(11) | required |
| seats_per_row | tinyint(3) unsigned | required, default 10 |
| status | enum('Draft','Pending','Published','Rejected','Cancelled') | required, default 'Draft' |
| record_datetime | datetime | required, default now |
| created_by | varchar(10) | required, links to users.user_id |

## ticket_types

Owner: **Sasha ("Tickets"); Moses's Organiser Ticket types page edits rows**. Shared.

Group: Organiser. Ticket tiers of an event: name, price, quantity, how many sold, sales dates, visible or hidden.

| Column | Type | Notes |
|---|---|---|
| tier_id | varchar(10) | primary key, required |
| event_id | varchar(10) | required, links to events.event_id |
| name | varchar(40) | required |
| price | decimal(8,2) | required |
| quantity | int(11) | required |
| sold | int(11) | required, default 0 |
| sales_start | date | default NULL |
| sales_end | date | default NULL |
| visible | tinyint(1) | required, default 1 |
| record_datetime | datetime | required, default now |
| created_by | varchar(10) | required, links to users.user_id |
| blurb | varchar(80) | default NULL |
| perks | varchar(400) | default NULL |

## event_speakers

Owner: **Moses (extra)**. Added for the organiser event form.

Group: Organiser. Speakers / headliners shown on the public event page (photo file is Images/speakers/<speaker id>.jpg).

| Column | Type | Notes |
|---|---|---|
| speaker_id | varchar(10) | primary key, required |
| event_id | varchar(10) | required, links to events.event_id |
| name | varchar(60) | required |
| role | varchar(60) | default NULL |
| sort_order | tinyint(4) | required, default 0 |
| record_datetime | datetime | required, default now |
| created_by | varchar(10) | required, default 'system' |

## organiser_preferences

Owner: **Moses (extra)**.

Group: Organiser. Email notification choices, time zone and default category of one organiser.

| Column | Type | Notes |
|---|---|---|
| pref_id | varchar(10) | primary key, required |
| organiser_id | varchar(10) | required, links to users.user_id |
| order_emails | tinyint(1) | required, default 1 |
| status_emails | tinyint(1) | required, default 1 |
| weekly_summary | tinyint(1) | required, default 0 |
| timezone | varchar(40) | required |
| default_category | varchar(20) | default NULL |
| record_datetime | datetime | required, default now |
| created_by | varchar(10) | required, links to users.user_id |

## orders

Owner: **Sasha**.

Group: Customer. One purchase: who bought, which event and tier, quantity, total, status (Paid, Refunded, Dispute).

| Column | Type | Notes |
|---|---|---|
| order_id | varchar(12) | primary key, required |
| event_id | varchar(10) | required, links to events.event_id |
| tier_id | varchar(10) | required, links to ticket_types.tier_id |
| customer_id | varchar(10) | required, links to users.user_id |
| quantity | int(11) | required |
| total | decimal(10,2) | required |
| order_date | date | required |
| status | enum('Paid','Refunded','Dispute') | required, default 'Paid' |
| record_datetime | datetime | required, default now |
| created_by | varchar(10) | required, links to users.user_id |

## seats

Owner: **Sasha**.

Group: Customer. One row per taken seat (for example B2) of an order. A refund deletes the rows so the seat can be sold again.

| Column | Type | Notes |
|---|---|---|
| seat_id | varchar(10) | primary key, required |
| event_id | varchar(10) | required, links to events.event_id |
| seat_label | varchar(8) | required |
| order_id | varchar(20) | required, links to orders.order_id |
| record_datetime | datetime | required, default now |
| created_by | varchar(10) | required, links to users.user_id |

## event_approvals

Owner: **Moses (extra)**.

Group: Admin. Approve / Reject / Unpublish decisions on an event, with the reason shown to the organiser.

| Column | Type | Notes |
|---|---|---|
| approval_id | varchar(10) | primary key, required |
| event_id | varchar(10) | required, links to events.event_id |
| decision | enum('Approved','Rejected','Unpublished') | required |
| reason | varchar(200) | default NULL |
| record_datetime | datetime | required, default now |
| created_by | varchar(10) | required, links to users.user_id |

## payouts

Owner: **Moses (extra)**.

Group: Admin. Money owed to an organiser after an event: amount, bank verified yes/no, status (Held, Ready, Released).

| Column | Type | Notes |
|---|---|---|
| payout_id | varchar(10) | primary key, required |
| organiser_id | varchar(10) | required, links to users.user_id |
| event_id | varchar(10) | required, links to events.event_id |
| amount | decimal(10,2) | required |
| bank_verified | tinyint(1) | required, default 0 |
| status | enum('Ready','Held','Released') | required, default 'Held' |
| record_datetime | datetime | required, default now |
| created_by | varchar(10) | required, links to users.user_id |

## reports

Owner: **Moses (extra)**.

Group: Admin. Complaints about a user: reason, status (New, Open, Closed), note.

| Column | Type | Notes |
|---|---|---|
| report_id | varchar(10) | primary key, required |
| reported_user_id | varchar(10) | required, links to users.user_id |
| reason | varchar(60) | required |
| status | enum('New','Open','Closed') | required, default 'New' |
| note | varchar(200) | default NULL |
| record_datetime | datetime | required, default now |
| created_by | varchar(10) | required, links to users.user_id |

## audit_log

Owner: **Moses (extra)**.

Group: Admin. Written by every action that changes data: who did what and when. Read-only in the Admin pages.

| Column | Type | Notes |
|---|---|---|
| audit_id | varchar(10) | primary key, required |
| action | varchar(60) | required |
| detail | varchar(150) | default NULL |
| record_datetime | datetime | required, default now |
| created_by | varchar(10) | required, links to users.user_id |

## admin_settings

Owner: **Moses**. Common table (every project).

Group: Admin. Key / value platform settings (session timeout, rules) and the landing page texts (group Landing).

| Column | Type | Notes |
|---|---|---|
| setting_id | varchar(10) | primary key, required |
| setting_group | varchar(30) | required |
| setting_key | varchar(40) | required |
| setting_value | varchar(100) | required |
| record_datetime | datetime | required, default now |
| created_by | varchar(10) | required, links to users.user_id |
