<?php /* ADDED by Moses: the Payouts page (events waiting for a payout, payout list, bank check, Hold / Ready / Release). WHY: money must not be released before the organiser's bank is verified. */ ?>
<?php // ADMIN / view_payouts.php (HTML only). Needs: $list, $waiting ?>
        <div class="page-head"><div><div class="label">Admin</div><h1>Payouts</h1></div></div>

        <?php if (count($waiting) > 0) { ?>
          <div class="card plain" style="margin-bottom:24px">
            <div class="card-head"><span class="label">Finished events without a payout</span></div>
            <div class="card-body">
              <?php foreach ($waiting as $w) { ?>
                <form method="post" action="controller_admin.php" style="display:flex;gap:12px;align-items:center;margin-bottom:8px">
                  <input type="hidden" name="cmd" value="CreatePayout"><input type="hidden" name="event_id" value="<?php echo h($w["event_id"]); ?>">
                  <span style="flex:1"><b><?php echo h($w["title"]); ?></b> by <?php echo h($w["organiser"]); ?> &middot; paid sales <?php echo h(money($w["revenue"])); ?></span>
                  <button class="btn small primary" type="submit">Create payout</button>
                </form>
              <?php } ?>
            </div>
          </div>
        <?php } ?>

        <?php if (count($list) === 0) { ?><div class="empty">No payouts yet.</div><?php } else { ?>
        <table>
          <tr><th>Payout</th><th>Event</th><th>Organiser</th><th>Amount</th><th>Bank</th><th>Status</th><th></th></tr>
          <?php foreach ($list as $p) { ?>
            <tr>
              <td class="nowrap"><?php echo h($p["payout_id"]); ?></td><td><?php echo h($p["title"]); ?></td><td><?php echo h($p["organiser"]); ?></td>
              <td><?php echo h(money($p["amount"])); ?></td>
              <td><?php echo $p["bank_verified"] ? tag("Active") : tag("Held"); ?> <span class="muted small"><?php echo $p["bank_verified"] ? "verified" : "not verified"; ?></span>
                <?php if ($p["status"] !== "Released") { ?>
                <form method="post" action="controller_admin.php" style="margin-top:6px"><input type="hidden" name="cmd" value="VerifyBank"><input type="hidden" name="payout_id" value="<?php echo h($p["payout_id"]); ?>">
                  <button class="btn small" type="submit"><?php echo $p["bank_verified"] ? "Unverify" : "Verify bank"; ?></button></form>
                <?php } ?></td>
              <td><?php echo tag($p["status"]); ?></td>
              <td class="actions"><?php if ($p["status"] === "Released") { ?><span class="muted small">Paid out</span><?php } else { ?><div class="btns">
                <?php foreach (["Held" => "Hold", "Ready" => "Mark ready", "Released" => "Release"] as $value => $text) { if ($value !== $p["status"]) { ?>
                  <form method="post" action="controller_admin.php"<?php echo ($value === "Released") ? " data-confirm=\"Release this payout to the organiser?\"" : ""; ?>>
                    <input type="hidden" name="cmd" value="SetPayout"><input type="hidden" name="payout_id" value="<?php echo h($p["payout_id"]); ?>"><input type="hidden" name="status" value="<?php echo $value; ?>">
                    <button class="btn small<?php echo ($value === "Released") ? " primary" : ""; ?>" type="submit"><?php echo $text; ?></button></form>
                <?php } } ?>
              </div><?php } ?></td>
            </tr>
          <?php } ?>
        </table>
        <?php } ?>
