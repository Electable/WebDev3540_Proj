<?php // PUBLIC / view_done.php (HTML only). Owner: Sasha. The page after an order. Needs: $order, $event, $seat_list ?>
    <section class="wrap workflow-page">
      <div class="confirmation-card">
        <div class="success-mark">&#10003;</div>
        <span class="eyebrow">YOU'RE ALL SET</span>
        <h1>It's a date<span style="color:var(--coral)">.</span></h1>
        <p>Your order is confirmed. Your tickets are now in My tickets.</p>
        <div class="confirmation-summary">
          <div class="order-line"><span>Order number</span><strong><?php echo h($order["order_id"]); ?></strong></div>
          <div class="order-line"><span>Event</span><strong><?php echo h($event["title"]); ?></strong></div>
          <div class="order-line"><span>Date</span><strong><?php echo h(niceDate($event["event_date"], $event["start_time"])); ?></strong></div>
          <div class="order-line"><span>Venue</span><strong><?php echo h($event["venue"]); ?></strong></div>
          <div class="order-line"><span>Seats</span><strong><?php echo h(implode(", ", $seat_list)); ?></strong></div>
          <div class="order-total"><span>Total</span><strong><?php echo h(money($order["total"])); ?></strong></div>
        </div>
        <a class="search-button" href="controller_public.php?cmd=MyTickets">View my tickets</a>
        <a class="pill" href="controller_public.php?cmd=Events">Discover more events</a>
      </div>
    </section>
