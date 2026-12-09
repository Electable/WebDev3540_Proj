<?php // PUBLIC / view_done.php (HTML only). Owner: Sasha. CHANGED by Moses: now shows the payment result and a ticket card.
// Needs: $order, $event, $seat_list, $ticket (ticket type name), $holder (name, email), $last4 ?>
    <section class="wrap workflow-page">
      <p class="steps-line" style="text-align:center"><b>1 Seats</b> &rsaquo; <b>2 Details</b> &rsaquo; <b>3 Payment</b> &rsaquo; <b class="on">4 Tickets</b></p>
      <div class="confirmation-card">
        <div class="success-mark">&#10003;</div>
        <span class="eyebrow">PAYMENT SUCCESSFUL</span>
        <h1>You're going<span style="color:var(--coral)">.</span></h1>
        <p>Thank you<?php echo $holder ? ", " . h(explode(" ", $holder["name"])[0]) : ""; ?>! Your order is confirmed and your tickets are saved in My tickets.</p>

        <div class="ticket-card">
          <div class="ticket-main">
            <span class="ticket-label">EventHub ticket</span>
            <h2><?php echo h($event["title"]); ?></h2>
            <div class="ticket-grid">
              <div><span>Date</span><strong><?php echo h(niceDate($event["event_date"], $event["start_time"])); ?></strong></div>
              <div><span>Venue</span><strong><?php echo h($event["venue"]); ?></strong></div>
              <div><span>Ticket type</span><strong><?php echo h($ticket["name"] ?? "Ticket"); ?></strong></div>
              <div><span>Seats</span><strong><?php echo h(implode(", ", $seat_list)); ?></strong></div>
              <div><span>Ticket holder</span><strong><?php echo h($holder["name"] ?? ""); ?></strong></div>
              <div><span>Order number</span><strong><?php echo h($order["order_id"]); ?></strong></div>
            </div>
          </div>
          <div class="ticket-stub">
            <span class="ticket-label">Admit</span>
            <strong class="ticket-count"><?php echo count($seat_list); ?></strong>
            <span class="ticket-label"><?php echo count($seat_list) === 1 ? "person" : "people"; ?></span>
          </div>
        </div>

        <div class="confirmation-summary">
          <div class="order-line"><span>Payment</span><strong>Paid by card<?php echo $last4 !== "" ? " ending " . h($last4) : ""; ?></strong></div>
          <div class="order-line"><span>Status</span><strong>Paid</strong></div>
          <div class="order-total"><span>Total paid</span><strong><?php echo h(money($order["total"])); ?></strong></div>
        </div>
        <a class="search-button" href="controller_public.php?cmd=MyTickets">View my tickets</a>
        <a class="pill" href="controller_public.php?cmd=Events">Discover more events</a>
      </div>
    </section>
