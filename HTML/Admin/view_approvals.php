<?php /* ADDED by Moses: the Event approvals page. WHY: the first design had the admin approve each new event before it went live; it is kept for old Pending events (organisers now publish directly). */ ?>
<?php // ADMIN / view_approvals.php (HTML only). Needs: $pending, $recent ?>
        <div class="page-head"><div><div class="label">Admin</div><h1>Event approvals</h1></div></div>

        <?php if (count($pending) === 0) { ?>
          <div class="empty">No events are waiting for approval.</div>
        <?php } ?>
        <?php foreach ($pending as $e) { ?>
          <div class="card plain" style="margin-bottom:20px">
            <div class="card-head"><span class="label"><?php echo h($e["category"]); ?> &middot; <?php echo h(showDate($e["event_date"])); ?> <?php echo h(showTime($e["start_time"])); ?> &middot; <?php echo h($e["venue"]); ?></span><?php echo tag("Review"); ?></div>
            <div class="card-body">
              <?php $cover = coverUrl($e["event_id"]); if ($cover !== "") { ?><img src="../<?php echo h($cover); ?>" alt="" style="display:block;width:100%;max-height:220px;object-fit:cover;border-radius:4px;margin-bottom:14px"><?php } ?>
              <h2><?php echo h($e["title"]); ?></h2>
              <p class="muted small">By <a href="controller_admin.php?cmd=UserDetail&id=<?php echo h($e["organiser_id"]); ?>"><u><?php echo h($e["organiser"]); ?></u></a> &middot; capacity <?php echo (int) $e["capacity"]; ?></p>
              <p style="margin:12px 0"><?php echo h($e["description"] ?: "No description."); ?></p>
              <form method="post" action="controller_admin.php" style="display:flex;gap:10px;align-items:center;flex-wrap:wrap">
                <input type="hidden" name="cmd" value="Decide"><input type="hidden" name="event_id" value="<?php echo h($e["event_id"]); ?>">
                <input type="text" name="reason" maxlength="200" placeholder="Reason (needed to reject)" style="flex:1;min-width:220px">
                <button class="btn primary" type="submit" name="decision" value="Approved">Approve</button>
                <button class="btn danger" type="submit" name="decision" value="Rejected">Reject</button>
              </form>
            </div>
          </div>
        <?php } ?>

        <h2 style="margin:32px 0 12px">Recent decisions</h2>
        <table>
          <tr><th>Event</th><th>Decision</th><th>Reason</th><th>By</th><th>When</th></tr>
          <?php foreach ($recent as $r) { ?>
            <tr><td><?php echo h($r["title"]); ?></td><td><?php echo tag($r["decision"]); ?></td><td><?php echo h($r["reason"]); ?></td><td><?php echo h($r["admin"]); ?></td><td class="nowrap"><?php echo h($r["record_datetime"]); ?></td></tr>
          <?php } ?>
        </table>
