<?php /* ADDED by Moses: one user's page (orders, reports, events, Set active / Flag / Suspend). WHY: moderation, an admin must be able to suspend an account and write down why. */ ?>
<?php // ADMIN / view_user_detail.php (HTML only). Needs: $user, $orders, $reports, $events ?>
        <div class="page-head">
          <div><div class="label"><?php echo h($user["user_type"]); ?> &middot; <?php echo h($user["user_id"]); ?></div>
            <h1><?php echo h($user["name"]); ?> <?php echo tag($user["status"]); ?></h1></div>
          <div class="buttons"><a class="btn" href="controller_admin.php?cmd=Users">Back to users</a></div>
        </div>

        <div class="grid2">
          <div class="card plain">
            <div class="card-head"><span class="label">Details</span></div>
            <div class="card-body">
              <p>Email: <?php echo h($user["email"]); ?></p>
              <p>Phone: <?php echo h($user["phone"] ?: "-"); ?></p>
              <p>City: <?php echo h($user["city"] ?: "-"); ?></p>
              <p>Joined: <?php echo h(showDate($user["record_datetime"])); ?></p>
            </div>
          </div>
          <div class="card plain">
            <div class="card-head"><span class="label">Account status</span></div>
            <div class="card-body">
              <?php if ($user["user_type"] === "Admin") { ?>
                <p class="muted">Admin accounts cannot be changed here.</p>
              <?php } else { ?>
                <form method="post" action="controller_admin.php">
                  <input type="hidden" name="cmd" value="SetUserStatus"><input type="hidden" name="user_id" value="<?php echo h($user["user_id"]); ?>">
                  <div class="field"><label for="reason">Reason (saved in the audit log)</label><input type="text" id="reason" name="reason" maxlength="80"></div>
                  <div style="display:flex;gap:10px;flex-wrap:wrap">
                    <?php foreach (["Active" => "Set active", "Flagged" => "Flag", "Suspended" => "Suspend"] as $value => $text) { if ($value !== $user["status"]) { ?>
                      <button class="btn<?php echo ($value === "Suspended") ? " danger" : ""; ?>" type="submit" name="status" value="<?php echo $value; ?>"<?php echo ($value === "Suspended") ? ' data-confirm="Suspend this user? They will not be able to log in."' : ""; ?>><?php echo $text; ?></button>
                    <?php } } ?>
                  </div>
                </form>
              <?php } ?>
            </div>
          </div>
        </div>

        <?php if ($user["user_type"] === "Organiser") { ?>
          <h2 style="margin:32px 0 12px">Events</h2>
          <?php if (count($events) === 0) { ?><div class="empty">No events.</div><?php } else { ?>
          <table><tr><th>Event</th><th>Date</th><th>Sold</th><th>Sales</th><th>Status</th></tr>
            <?php foreach ($events as $e) { ?>
              <tr><td><?php echo h($e["title"]); ?></td><td class="nowrap"><?php echo h(showDate($e["event_date"])); ?></td><td><?php echo (int) $e["sold"]; ?></td><td><?php echo h(money($e["revenue"])); ?></td><td><?php echo tag(eventLabel($e["status"], $e["event_date"])); ?></td></tr>
            <?php } ?>
          </table><?php } ?>
        <?php } else { ?>
          <h2 style="margin:32px 0 12px">Orders</h2>
          <?php if (count($orders) === 0) { ?><div class="empty">No orders.</div><?php } else { ?>
          <table><tr><th>Order</th><th>Event</th><th>Qty</th><th>Total</th><th>Date</th><th>Status</th></tr>
            <?php foreach ($orders as $o) { ?>
              <tr><td class="nowrap"><?php echo h($o["order_id"]); ?></td><td><?php echo h($o["title"]); ?></td><td><?php echo (int) $o["quantity"]; ?></td><td><?php echo h(money($o["total"])); ?></td><td class="nowrap"><?php echo h(showDate($o["order_date"])); ?></td><td><?php echo tag($o["status"]); ?></td></tr>
            <?php } ?>
          </table><?php } ?>
        <?php } ?>

        <h2 style="margin:32px 0 12px">Reports about this user</h2>
        <?php if (count($reports) === 0) { ?><div class="empty">No reports.</div><?php } else { ?>
        <table><tr><th>Report</th><th>Reason</th><th>Note</th><th>Status</th></tr>
          <?php foreach ($reports as $r) { ?>
            <tr><td class="nowrap"><?php echo h($r["report_id"]); ?></td><td><?php echo h($r["reason"]); ?></td><td><?php echo h($r["note"]); ?></td><td><?php echo tag($r["status"]); ?></td></tr>
          <?php } ?>
        </table><?php } ?>

        <form method="post" action="controller_admin.php" style="max-width:560px;margin-top:20px">
          <input type="hidden" name="cmd" value="AddReport"><input type="hidden" name="from" value="UserDetail"><input type="hidden" name="user_id" value="<?php echo h($user["user_id"]); ?>">
          <div class="row">
            <div class="field"><label for="r_reason">Reason</label><input type="text" id="r_reason" name="reason" maxlength="60"></div>
            <div class="field"><label for="r_note">Note (optional)</label><input type="text" id="r_note" name="note" maxlength="200"></div>
          </div>
          <button class="btn" type="submit">Add report</button>
        </form>
