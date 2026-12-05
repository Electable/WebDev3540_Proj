<?php // PUBLIC / view_tickets.php (HTML only). Owner: Sasha. Needs: $mine (orders of the customer, each with seat_list and the event fields) ?>
    <section class="wrap workflow-page">
      <div class="page-top"><span class="eyebrow">ALL IN ONE PLACE</span><h1>My tickets<span style="color:var(--coral)">.</span></h1><p>Your upcoming plans and booking details.</p></div>

      <?php if (count($mine) === 0) { ?>
        <div class="empty-tickets"><h3 style="font:400 25px Gloock,Georgia,serif;color:var(--ink)">No tickets yet</h3><p>Your booked events will appear here.</p><a class="search-button" href="controller_public.php?cmd=Events">Discover events</a></div>
      <?php } else { ?>
        <div class="ticket-list">
          <?php foreach ($mine as $t) {
            if ($t["status"] === "Refunded")            { $word = "Refunded";  $class = "grey"; }
            elseif ($t["event_status"] === "Cancelled") { $word = "Event cancelled"; $class = "bad"; }
            elseif ($t["event_date"] < date("Y-m-d"))   { $word = "Past event"; $class = "grey"; }
            else                                        { $word = "Confirmed"; $class = ""; } ?>
            <article class="ticket-item">
              <?php echo artBox(["event_id" => $t["event_id"], "category" => $t["category"]], false); ?>
              <div>
                <span class="eyebrow"><?php echo h($t["category"]); ?></span> <span class="status <?php echo $class; ?>"><?php echo h($word); ?></span>
                <h3><a href="controller_public.php?cmd=Event&id=<?php echo h($t["event_id"]); ?>"><?php echo h($t["title"]); ?></a></h3>
                <p><?php echo h(niceDate($t["event_date"], $t["start_time"])); ?> &middot; <?php echo h($t["venue"]); ?></p>
                <p>Seats: <?php echo h($t["seat_list"] ?: "none"); ?> &middot; <?php echo h($t["tier"]); ?> &middot; <?php echo h(money($t["total"])); ?></p>
              </div>
              <div class="ticket-code">Order<br><strong><?php echo h($t["order_id"]); ?></strong></div>
            </article>
          <?php } ?>
        </div>
      <?php } ?>
    </section>
