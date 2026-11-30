http://localhost/EventHub_PHP/setup.php  use for sample setup and test
Open http://localhost/EventHub_PHP/  

To integrate:
- Set DB_NAME in includes/config.php to the database name.
- The main website must authenticate users and set $_SESSION['user_id'] to the logged-in user's ID from the shared Users table. Optional session values: user_name, user_email, user_role.
- Both websites must run on the same host/domain and use the same PHP session cookie settings. If they are separate subdomains, configure a shared cookie domain and consistent session settings in both applications.
- If user primary key is not named id, update the integration queries/configuration.

How pages use tables:
- Event discovery/details: events + event_details + tickets.
- Seat selection: seats joined through tickets to the event.
- Checkout: inserts one orders row; its contents column stores the selected ticket/seat items as JSON; selected seats become sold in a transaction with SELECT ... FOR UPDATE.
- My Tickets: reads orders for the current shared-session user and expands the JSON contents to display seat labels/event information.

