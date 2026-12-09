<?php // PUBLIC / view_checkout.php (HTML only). Owner: Sasha. Needs: $event, $tier, $chosen (seat labels), $total, $customer (name, email), $error ?>
    <section class="wrap workflow-page">
      <a class="workflow-back" href="controller_public.php?cmd=Seats&id=<?php echo h($event["event_id"]); ?>&tier=<?php echo h($tier["tier_id"]); ?>" style="display:inline-block;text-decoration:none">&larr; Back to seats</a>
      <div class="page-top"><span class="eyebrow">ALMOST THERE</span><h1>Checkout<span style="color:var(--coral)">.</span></h1><p>Check your details and review your order.</p></div>
      <?php /* ADDED by Moses: step line */ ?><p class="steps-line"><b>1 Seats</b> &rsaquo; <b class="on">2 Details</b> &rsaquo; 3 Payment &rsaquo; 4 Tickets</p>

      <div class="checkout-layout">
        <form class="checkout-form" method="post" action="controller_public.php">
          <input type="hidden" name="cmd" value="Payment">   <?php /* CHANGED by Moses: the next step is Payment (was PlaceOrder) */ ?>
          <input type="hidden" name="event_id" value="<?php echo h($event["event_id"]); ?>">
          <input type="hidden" name="tier_id" value="<?php echo h($tier["tier_id"]); ?>">
          <?php foreach ($chosen as $label) { ?><input type="hidden" name="seats[]" value="<?php echo h($label); ?>"><?php } ?>

          <h2>Your details</h2>
          <?php if ($error !== "") { ?><div class="pay-error" role="alert"><?php echo h($error); ?></div><?php } ?>
          <label>Name<input class="readonly" type="text" value="<?php echo h($customer["name"]); ?>" readonly></label>
          <label>Email address<input class="readonly" type="text" value="<?php echo h($customer["email"]); ?>" readonly></label>
          <label class="check-row"><input type="checkbox" name="terms" value="1" required> I agree to the terms and conditions.</label>
          <button class="search-button full-button" type="submit">Continue to payment</button>
          <p class="fine-print">You will enter your payment details on the next page.</p>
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
