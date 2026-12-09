<?php // PUBLIC / view_payment.php (HTML only). ADDED by Moses (Public is Sasha's). The DEMO payment page.
// Needs: $event, $tier, $chosen, $total, $customer, $pay_name, $pay_error
// Nothing typed here is saved: the controller only checks the card LOOKS right (cardProblem) and books the seats. ?>
    <section class="wrap workflow-page">
      <a class="workflow-back" href="controller_public.php?cmd=Seats&id=<?php echo h($event["event_id"]); ?>&tier=<?php echo h($tier["tier_id"]); ?>" style="display:inline-block;text-decoration:none">&larr; Back to seats</a>
      <div class="page-top"><span class="eyebrow">SECURE PAYMENT</span><h1>Payment<span style="color:var(--coral)">.</span></h1><p>Enter your card details to complete the order.</p></div>
      <p class="steps-line"><b>1 Seats</b> &rsaquo; <b>2 Details</b> &rsaquo; <b class="on">3 Payment</b> &rsaquo; 4 Tickets</p>

      <div class="checkout-layout">
        <form class="checkout-form" method="post" action="controller_public.php" autocomplete="on" novalidate id="payForm">
          <input type="hidden" name="cmd" value="PlaceOrder">
          <input type="hidden" name="event_id" value="<?php echo h($event["event_id"]); ?>">
          <input type="hidden" name="tier_id" value="<?php echo h($tier["tier_id"]); ?>">
          <input type="hidden" name="terms" value="1">
          <?php foreach ($chosen as $label) { ?><input type="hidden" name="seats[]" value="<?php echo h($label); ?>"><?php } ?>

          <h2>Card details</h2>
          <?php if ($pay_error !== "") { ?><div class="pay-error" role="alert"><?php echo h($pay_error); ?></div><?php } ?>
          <div class="demo-note"><b>Demo payment.</b> No money is taken and your card details are never saved. Try the test card 4242 4242 4242 4242, any future expiry (for example 12/30) and any 3 digit code.</div>
          <label>Name on card<input type="text" name="card_name" autocomplete="cc-name" maxlength="60" value="<?php echo h($pay_name); ?>" placeholder="As shown on the card" required></label>
          <label>Card number<input type="text" name="card_number" id="cardNumber" inputmode="numeric" autocomplete="cc-number" maxlength="23" placeholder="1234 5678 9012 3456" required></label>
          <div class="form-row">
            <label>Expiry date<input type="text" name="card_expiry" id="cardExpiry" inputmode="numeric" autocomplete="cc-exp" maxlength="5" placeholder="MM/YY" required></label>
            <label>Security code<input type="password" name="card_cvv" id="cardCvv" inputmode="numeric" autocomplete="cc-csc" maxlength="4" placeholder="CVV" required></label>
          </div>
          <button class="search-button full-button" type="submit" id="payBtn">Pay <?php echo h(money($total)); ?></button>
          <p class="fine-print">By paying you confirm the order below. This is a school project: the payment is simulated.</p>
        </form>

        <aside class="panel-card">
          <span class="eyebrow">ORDER SUMMARY</span>
          <h3 style="margin-top:14px"><?php echo h($event["title"]); ?></h3>
          <div class="order-line"><span>Date</span><strong><?php echo h(niceDate($event["event_date"], $event["start_time"])); ?></strong></div>
          <div class="order-line"><span>Ticket type</span><strong><?php echo h($tier["name"]); ?> &middot; <?php echo h(money($tier["price"])); ?></strong></div>
          <div class="order-line"><span>Seats</span><strong><?php echo h(implode(", ", $chosen)); ?></strong></div>
          <div class="order-total"><span>Total</span><strong><?php echo h(money($total)); ?></strong></div>
        </aside>
      </div>
    </section>
    <script>
      // make the card fields easy to type: groups of 4 digits, MM/YY, digits only
      (function () {
        var num = document.getElementById("cardNumber"), exp = document.getElementById("cardExpiry"), cvv = document.getElementById("cardCvv");
        num.addEventListener("input", function () { num.value = num.value.replace(/\D/g, "").slice(0, 19).replace(/(.{4})/g, "$1 ").trim(); });
        exp.addEventListener("input", function () { var d = exp.value.replace(/\D/g, "").slice(0, 4); exp.value = d.length > 2 ? d.slice(0, 2) + "/" + d.slice(2) : d; });
        cvv.addEventListener("input", function () { cvv.value = cvv.value.replace(/\D/g, "").slice(0, 4); });
        document.getElementById("payForm").addEventListener("submit", function () { var b = document.getElementById("payBtn"); b.disabled = true; b.textContent = "Processing payment..."; });
      })();
    </script>
