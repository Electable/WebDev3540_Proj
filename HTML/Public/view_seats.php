<?php // PUBLIC / view_seats.php (HTML only). Owner: Sasha. Needs: $event, $tiers, $layout, $taken, $chosen_tier ?>
    <section class="wrap workflow-page">
      <a class="workflow-back" href="controller_public.php?cmd=Event&id=<?php echo h($event["event_id"]); ?>" style="display:inline-block;text-decoration:none">&larr; Back to event</a>

      <div class="page-top"><span class="eyebrow">MAKE IT YOURS</span><h1>Choose your seats<span style="color:var(--coral)">.</span></h1><p><?php echo h($event["title"]); ?> &middot; pick a ticket type, then the seats you want.</p></div>

      <form method="post" action="controller_public.php" id="seatForm">
        <input type="hidden" name="cmd" value="Checkout">
        <input type="hidden" name="event_id" value="<?php echo h($event["event_id"]); ?>">

        <div class="seat-layout">
          <div class="panel-card">
            <span class="eyebrow">TICKET TYPE</span>
            <div class="tier-list" style="margin-top:14px">
              <?php foreach ($tiers as $t) { $ok = ($t["left"] > 0); ?>
                <label class="tier-option<?php echo $ok ? "" : " disabled"; ?>">
                  <span><input type="radio" name="tier_id" value="<?php echo h($t["tier_id"]); ?>" data-price="<?php echo h($t["price"]); ?>"
                    <?php echo $ok ? "" : " disabled"; ?><?php echo ($chosen_tier === $t["tier_id"] && $ok) ? " checked" : ""; ?>><?php echo h($t["name"]); ?>
                    <small style="color:#99918b">&nbsp;<?php echo $ok ? $t["left"] . " left" : "sold out"; ?></small></span>
                  <strong><?php echo h(money($t["price"])); ?></strong>
                </label>
              <?php } ?>
            </div>

            <div class="stage">STAGE</div>
            <div class="map-scroll">
              <?php /* CHANGED by Moses: the grid has as many columns as the organiser chose (events.seats_per_row, default 10) */ $cols = max(1, (int) ($event["seats_per_row"] ?? 10)); ?>
              <div class="pick-map" style="grid-template-columns:repeat(<?php echo $cols; ?>,minmax(28px,1fr));min-width:<?php echo $cols * 35; ?>px">
                <?php foreach ($layout as $row) { foreach ($row as $label) { $isTaken = isset($taken[$label]); ?>
                  <label class="pick<?php echo $isTaken ? " taken" : ""; ?>" title="<?php echo h($label . ($isTaken ? " - taken" : "")); ?>">
                    <input type="checkbox" name="seats[]" value="<?php echo h($label); ?>"<?php echo $isTaken ? " disabled" : ""; ?>><span><?php echo h($label); ?></span>
                  </label>
                <?php } } ?>
              </div>
            </div>
            <div class="seat-legend"><span><i class="seat-dot"></i>Available</span><span><i class="seat-dot selected"></i>Selected</span><span><i class="seat-dot occupied"></i>Taken</span></div>
          </div>

          <aside class="panel-card">
            <span class="eyebrow">YOUR SELECTION</span>
            <h3 style="margin-top:14px"><?php echo h($event["title"]); ?></h3>
            <div class="selected-list" id="selectedList">No seats selected yet.</div>
            <div class="order-total"><span>Total</span><strong id="total">$0.00</strong></div>
            <button class="search-button full-button" id="continueBtn" type="submit" disabled>Continue to checkout</button>
            <p class="fine-print" style="margin-top:12px">You can choose up to 10 seats in one order.</p>
          </aside>
        </div>
      </form>
    </section>

    <script>
      // keep the summary, the total and the button up to date
      var form = document.getElementById("seatForm");
      function update() {
        var seats = form.querySelectorAll('input[name="seats[]"]:checked');
        var tier = form.querySelector('input[name="tier_id"]:checked');
        var names = [];
        seats.forEach(function (s) { names.push(s.value); });
        document.getElementById("selectedList").textContent = names.length ? names.join(", ") : "No seats selected yet.";
        var price = tier ? parseFloat(tier.getAttribute("data-price")) : 0;
        document.getElementById("total").textContent = "$" + (names.length * price).toFixed(2);
        document.getElementById("continueBtn").disabled = !(tier && names.length > 0 && names.length <= 10);
      }
      form.addEventListener("change", function (e) {
        if (e.target.name === "seats[]" && form.querySelectorAll('input[name="seats[]"]:checked').length > 10) { e.target.checked = false; }
        update();
      });
      update();
    </script>
