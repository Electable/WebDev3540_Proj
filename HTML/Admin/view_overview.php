<?php /* ADDED by Moses: the Overview dashboard (totals, live events, top events, new reports, recent audit rows). WHY: the first page an admin sees, to know what needs attention. */ ?>
<?php // ADMIN / view_overview.php (HTML only). Needs: $totals, $live, $pending, $reports, $audit, $best
$max = 1;
foreach ($best as $b) { if ($b["revenue"] > $max) { $max = $b["revenue"]; } }
?>
        <div class="page-head"><div><div class="label">Admin</div><h1>Overview</h1></div></div>

        <div class="stats">
          <div class="stat"><div class="label">Gross sales</div><div class="number"><?php echo h(money($totals["money"])); ?></div><div class="note"><?php echo (int) $totals["n"]; ?> orders</div></div>
          <div class="stat"><div class="label">Live events</div><div class="number"><?php echo $live; ?></div><div class="note">Published and upcoming</div></div>
          <div class="stat"><div class="label">Waiting for approval</div><div class="number"><?php echo count($pending); ?></div><div class="note"><a href="controller_admin.php?cmd=Approvals">Review now</a></div></div>
          <div class="stat"><div class="label">Users</div><div class="number"><?php echo countUsers($conn, "Customer") + countUsers($conn, "Organiser"); ?></div><div class="note"><?php echo countUsers($conn, "Organiser"); ?> organisers, <?php echo countUsers($conn, "Customer"); ?> customers</div></div>
        </div>

        <div class="grid2">
          <div class="card plain">
            <div class="card-head"><span class="label">Top events by sales</span></div>
            <div class="card-body">
              <?php foreach ($best as $b) { ?>
                <div class="hbar"><div class="top"><span><?php echo h($b["title"]); ?></span><span><?php echo h(money($b["revenue"])); ?></span></div>
                  <div class="track"><div class="fill" style="width:<?php echo round($b["revenue"] / $max * 100); ?>%"></div></div></div>
              <?php } ?>
            </div>
          </div>
          <div class="card plain">
            <div class="card-head"><span class="label">Needs attention</span></div>
            <div class="card-body">
              <?php if (count($pending) === 0 && count($reports) === 0) { ?><p class="muted">Nothing is waiting.</p><?php } ?>
              <?php foreach ($pending as $p) { ?>
                <p><?php echo tag("Review"); ?> <a href="controller_admin.php?cmd=Approvals"><u><?php echo h($p["title"]); ?></u></a> <span class="muted small">by <?php echo h($p["organiser"]); ?></span></p>
              <?php } ?>
              <?php foreach ($reports as $r) { ?>
                <p><?php echo tag("New"); ?> <a href="controller_admin.php?cmd=Reports"><u>Report on <?php echo h($r["reported"]); ?></u></a> <span class="muted small"><?php echo h($r["reason"]); ?></span></p>
              <?php } ?>
            </div>
          </div>
        </div>

        <h2 style="margin:32px 0 12px">Latest activity</h2>
        <table>
          <tr><th>When</th><th>Who</th><th>Action</th><th>Detail</th></tr>
          <?php foreach ($audit as $a) { ?>
            <tr><td class="nowrap"><?php echo h($a["record_datetime"]); ?></td><td><?php echo h($a["who"]); ?></td><td><?php echo h($a["action"]); ?></td><td><?php echo h($a["detail"]); ?></td></tr>
          <?php } ?>
        </table>
