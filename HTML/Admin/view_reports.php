<?php /* ADDED by Moses: the Reports page (filter, add report, change status). WHY: view and handle complaints about users. */ ?>
<?php // ADMIN / view_reports.php (HTML only). Needs: $list, $status, $users ?>
        <div class="page-head"><div><div class="label">Admin</div><h1>Reports</h1></div></div>

        <div class="tabs">
          <?php foreach (["" => "All", "New" => "New", "Open" => "Open", "Closed" => "Closed"] as $value => $text) { ?>
            <a href="controller_admin.php?cmd=Reports&status=<?php echo $value; ?>"<?php echo ($value === $status) ? ' class="active"' : ""; ?>><?php echo $text; ?></a>
          <?php } ?>
        </div>

        <?php if (count($list) === 0) { ?><div class="empty">No reports here.</div><?php } else { ?>
        <table>
          <tr><th>Report</th><th>User</th><th>Reason</th><th>Status</th><th>Note and action</th></tr>
          <?php foreach ($list as $r) { ?>
            <tr>
              <td class="nowrap"><?php echo h($r["report_id"]); ?></td>
              <td><a href="controller_admin.php?cmd=UserDetail&id=<?php echo h($r["reported_user_id"]); ?>"><u><?php echo h($r["reported"]); ?></u></a></td>
              <td><?php echo h($r["reason"]); ?></td><td><?php echo tag($r["status"]); ?></td>
              <td>
                <form method="post" action="controller_admin.php" style="display:flex;gap:6px">
                  <input type="hidden" name="cmd" value="SetReport"><input type="hidden" name="report_id" value="<?php echo h($r["report_id"]); ?>">
                  <input type="text" name="note" maxlength="200" value="<?php echo h($r["note"]); ?>" placeholder="Note">
                  <?php foreach (["New", "Open", "Closed"] as $s) { if ($s !== $r["status"]) { ?>
                    <button class="btn small" type="submit" name="status" value="<?php echo $s; ?>"><?php echo $s === "Closed" ? "Close" : ($s === "Open" ? "Open" : "Reset"); ?></button>
                  <?php } } ?>
                </form>
              </td>
            </tr>
          <?php } ?>
        </table>
        <?php } ?>

        <h2 style="margin:32px 0 12px">New report</h2>
        <form method="post" action="controller_admin.php" style="max-width:720px">
          <input type="hidden" name="cmd" value="AddReport">
          <div class="row">
            <div class="field"><label for="user_id">User</label>
              <select id="user_id" name="user_id">
                <?php foreach ($users as $u) { if ($u["user_type"] !== "Admin") { ?>
                  <option value="<?php echo h($u["user_id"]); ?>"><?php echo h($u["name"]); ?> (<?php echo h($u["user_type"]); ?>)</option>
                <?php } } ?>
              </select></div>
            <div class="field"><label for="reason">Reason</label><input type="text" id="reason" name="reason" maxlength="60"></div>
          </div>
          <div class="field"><label for="note">Note (optional)</label><input type="text" id="note" name="note" maxlength="200"></div>
          <button class="btn primary" type="submit">Add report</button>
        </form>
