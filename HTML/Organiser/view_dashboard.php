<?php
// ORGANISER / view_dashboard.php  (HTML only). Needs: $event, $tiers, $orders, $order_count, $decision
$status = eventLabel($event["status"], $event["event_date"]);
$fill = ($event["capacity"] > 0) ? round($event["sold"] / $event["capacity"] * 100) : 0;
$max = 1;
foreach ($tiers as $t) { if ($t["sold"] * $t["price"] > $max) { $max = $t["sold"] * $t["price"]; } }
?>
    <div class="page-head">
      <div>
        <div class="label"><?php echo h($event["category"]); ?> &middot; <?php echo h(showDate($event["event_date"])); ?> <?php echo h(showTime($event["start_time"])); ?> &middot; <?php echo h($event["venue"]); ?></div>
        <h1><?php echo h($event["title"]); ?> <?php echo tag($status); ?></h1>
      </div>
      <div class="buttons" style="display:flex;gap:10px">
        <a class="btn" href="controller_organiser.php?cmd=TicketTypes&id=<?php echo h($event["event_id"]); ?>">Ticket types</a>
        <a class="btn" href="controller_organiser.php?cmd=Seats&id=<?php echo h($event["event_id"]); ?>">Seats</a>
        <?php if (canEdit($event)) { ?>
          <a class="btn" href="controller_organiser.php?cmd=CreateEvent&id=<?php echo h($event["event_id"]); ?>">Edit</a>
          <form method="post" action="controller_organiser.php">
            <input type="hidden" name="cmd" value="SubmitEvent"><input type="hidden" name="id" value="<?php echo h($event["event_id"]); ?>">
            <button class="btn primary" type="submit">Publish</button>
          </form>
        <?php } ?>
        <?php if ($event["status"] !== "Cancelled" && $event["event_date"] >= date("Y-m-d")) { ?>
          <form method="post" action="controller_organiser.php" data-confirm="Cancel this event? Customers will no longer be able to buy tickets.">
            <input type="hidden" name="cmd" value="CancelEvent"><input type="hidden" name="id" value="<?php echo h($event["event_id"]); ?>">
            <button class="btn danger" type="submit">Cancel event</button>
          </form>
        <?php } ?>
      </div>
    </div>

    <?php if ($decision) { ?>
      <p class="notice bad">Rejected by an admin: <?php echo h($decision["reason"] ?? "No reason given."); ?> Edit the event and publish it again.</p>
    <?php } ?>

    <div class="stats">
      <div class="stat"><div class="label">Tickets sold</div><div class="number"><?php echo (int) $event["sold"]; ?></div><div class="note">of <?php echo (int) $event["capacity"]; ?> (<?php echo $fill; ?>%)</div></div>
      <div class="stat"><div class="label">Gross sales</div><div class="number"><?php echo h(money($event["revenue"])); ?></div><div class="note">Refunds not counted</div></div>
      <div class="stat"><div class="label">Orders</div><div class="number"><?php echo $order_count; ?></div><div class="note">Paid or disputed</div></div>
      <div class="stat"><div class="label">Ticket types</div><div class="number"><?php echo count($tiers); ?></div><div class="note"><?php echo h($event["venue"]); ?></div></div>
    </div>

    <div class="grid2">
      <div class="card plain">
        <div class="card-head"><span class="label">Sales by ticket type</span></div>
        <div class="card-body">
          <?php if (count($tiers) === 0) { ?><p class="muted">No ticket types yet.</p><?php } ?>
          <?php foreach ($tiers as $t) { $money = $t["sold"] * $t["price"]; ?>
            <div class="hbar"><div class="top"><span><?php echo h($t["name"]); ?> (<?php echo (int) $t["sold"]; ?>/<?php echo (int) $t["quantity"]; ?>)</span><span><?php echo h(money($money)); ?></span></div>
              <div class="track"><div class="fill" style="width:<?php echo round($money / $max * 100); ?>%"></div></div></div>
          <?php } ?>
        </div>
      </div>
      <div class="card plain">
        <div class="card-head"><span class="label">About this event</span></div>
        <div class="card-body">
          <?php $cover = coverUrl($event["event_id"]); if ($cover !== "") { ?><img src="../<?php echo h($cover); ?>" alt="" style="display:block;width:100%;max-height:200px;object-fit:cover;border-radius:4px;margin-bottom:12px"><?php } ?>
          <p><?php echo h($event["description"] ?: "No description."); ?></p>
        </div>
      </div>
    </div>

    <h2 style="margin:32px 0 12px">Orders</h2>
    <?php if (count($orders) === 0) { ?>
      <div class="empty">No orders yet.</div>
    <?php } else { ?>
      <table>
        <tr><th>Order</th><th>Customer</th><th>Ticket type</th><th>Qty</th><th>Total</th><th>Date</th><th>Status</th></tr>
        <?php foreach ($orders as $o) { ?>
          <tr><td class="nowrap"><?php echo h($o["order_id"]); ?></td><td><?php echo h($o["customer"]); ?></td><td><?php echo h($o["tier"]); ?></td>
              <td><?php echo (int) $o["quantity"]; ?></td><td><?php echo h(money($o["total"])); ?></td>
              <td class="nowrap"><?php echo h(showDate($o["order_date"])); ?></td><td><?php echo tag($o["status"]); ?></td></tr>
        <?php } ?>
      </table>
    <?php } ?>
