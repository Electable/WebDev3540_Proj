<?php // ORGANISER / view_seats.php (HTML only). Needs: $event, $layout (rows of seat labels), $taken (label => order and customer) ?>
    <div class="page-head">
      <div>
        <div class="label"><?php echo h($event["title"]); ?> &middot; capacity <?php echo (int) $event["capacity"]; ?> (<?php echo (int) ceil($event["capacity"] / max(1, (int) ($event["seats_per_row"] ?? 10))); ?> rows of <?php echo (int) ($event["seats_per_row"] ?? 10); ?>)</div>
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

    <?php /* ADDED by Moses: edit the number of seats and the shape of the map, also after the event is published */
      $perRow = (int) ($event["seats_per_row"] ?? 10); if ($perRow < 1) { $perRow = 10; } ?>
    <?php if ($event["status"] !== "Cancelled") { ?>
    <div class="card plain" style="margin-bottom:24px">
      <div class="card-head"><span class="label">Change the seat map</span></div>
      <div class="card-body">
        <form method="post" action="controller_organiser.php?cmd=SaveSeatLayout" style="display:flex;gap:16px;flex-wrap:wrap;align-items:flex-end">
          <input type="hidden" name="event_id" value="<?php echo h($event["event_id"]); ?>">
          <div class="field" style="margin:0"><label for="seat_rows">Rows</label><input type="number" id="seat_rows" name="seat_rows" min="1" value="<?php echo (int) ceil($total / $perRow); ?>" style="width:110px"></div>
          <div class="field" style="margin:0"><label for="seats_per_row">Seats per row (columns)</label><input type="number" id="seats_per_row" name="seats_per_row" min="1" max="50" value="<?php echo $perRow; ?>" style="width:150px"></div>
          <div class="field" style="margin:0"><label for="capacity">Total seats</label><input type="number" id="capacity" name="capacity" min="1" value="<?php echo $total; ?>" style="width:130px"></div>
          <button class="btn primary" type="submit">Save seat map</button>
        </form>
        <p class="muted small" style="margin-top:12px">Rows &times; seats per row = total seats. You cannot go below the <?php echo $count; ?> seats already sold or the tickets on the Ticket types page.</p>
      </div>
    </div>
    <script>
      (function () {
        var rows = document.getElementById("seat_rows"), cols = document.getElementById("seats_per_row"), total = document.getElementById("capacity");
        function fromRowsCols() { var r = parseInt(rows.value, 10), c = parseInt(cols.value, 10); if (r > 0 && c > 0) { total.value = r * c; } }
        function fromTotal() { var t = parseInt(total.value, 10), c = parseInt(cols.value, 10); if (t > 0 && c > 0) { rows.value = Math.ceil(t / c); } }
        rows.addEventListener("input", fromRowsCols); cols.addEventListener("input", fromTotal); total.addEventListener("input", fromTotal);
      })();
    </script>
    <?php } ?>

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
