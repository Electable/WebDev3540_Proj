<?php // ORGANISER / view_seats.php (HTML only). Needs: $event, $layout (rows of seat labels), $taken (label => order and customer) ?>
    <div class="page-head">
      <div>
        <div class="label"><?php echo h($event["title"]); ?> &middot; capacity <?php echo (int) $event["capacity"]; ?></div>
        <h1>Seats</h1>
      </div>
      <div class="buttons" style="display:flex;gap:10px">
        <a class="btn" href="controller_organiser.php?cmd=Dashboard&id=<?php echo h($event["event_id"]); ?>">Back to dashboard</a>
      </div>
    </div>

    <?php $total = (int) $event["capacity"]; $count = count($taken); ?>
    <div class="stats" style="margin-bottom:24px">
      <div class="stat"><div class="label">Taken</div><div class="number"><?php echo $count; ?></div></div>
      <div class="stat"><div class="label">Available</div><div class="number"><?php echo max(0, $total - $count); ?></div></div>
      <div class="stat"><div class="label">Total seats</div><div class="number"><?php echo $total; ?></div></div>
    </div>

    <div class="card plain">
      <div class="card-head"><span class="label">Seat map</span>
        <span class="legend"><i class="seat-dot"></i> Available <i class="seat-dot taken"></i> Taken</span></div>
      <div class="card-body">
        <div class="seat-stage">STAGE</div>
        <div class="seat-map">
          <?php foreach ($layout as $row) { ?>
            <div class="seat-row">
              <?php foreach ($row as $label) {
                $isTaken = isset($taken[$label]);
                $hint = $isTaken ? $label . " - " . $taken[$label]["customer"] . " (" . $taken[$label]["order_id"] . ")" : $label . " - available"; ?>
                <span class="seat<?php echo $isTaken ? " taken" : ""; ?>" title="<?php echo h($hint); ?>"><?php echo h($label); ?></span>
              <?php } ?>
            </div>
          <?php } ?>
        </div>
      </div>
    </div>

    <h2 style="margin:32px 0 12px">Taken seats</h2>
    <?php if ($count === 0) { ?>
      <div class="empty">No seats taken yet.</div>
    <?php } else { ?>
      <table>
        <tr><th>Seat</th><th>Customer</th><th>Order</th></tr>
        <?php foreach ($taken as $label => $s) { ?>
          <tr><td class="nowrap"><b><?php echo h($label); ?></b></td><td><?php echo h($s["customer"]); ?></td><td class="nowrap"><?php echo h($s["order_id"]); ?></td></tr>
        <?php } ?>
      </table>
    <?php } ?>
