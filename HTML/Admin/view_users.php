<?php /* ADDED by Moses: the Users page with search, type and status filters. WHY: entry point for moderation. */ ?>
<?php // ADMIN / view_users.php (HTML only). Needs: $list, $q, $type, $status ?>
        <div class="page-head"><div><div class="label">Admin</div><h1>Users</h1></div></div>

        <form method="get" action="controller_admin.php" class="toolbar">
          <input type="hidden" name="cmd" value="Users">
          <input type="text" name="q" placeholder="Name, email or ID" value="<?php echo h($q); ?>">
          <select name="type">
            <?php foreach (["" => "All types", "Organiser" => "Organiser", "Customer" => "Customer", "Admin" => "Admin"] as $value => $text) { ?>
              <option value="<?php echo $value; ?>"<?php echo ($value === $type) ? " selected" : ""; ?>><?php echo $text; ?></option>
            <?php } ?>
          </select>
          <select name="status">
            <?php foreach (["" => "All statuses", "Active" => "Active", "Flagged" => "Flagged", "Suspended" => "Suspended"] as $value => $text) { ?>
              <option value="<?php echo $value; ?>"<?php echo ($value === $status) ? " selected" : ""; ?>><?php echo $text; ?></option>
            <?php } ?>
          </select>
          <button class="btn" type="submit">Filter</button>
        </form>

        <?php if (count($list) === 0) { ?><div class="empty">No users match.</div><?php } else { ?>
        <table>
          <tr><th>ID</th><th>Name</th><th>Email</th><th>Type</th><th>City</th><th>Joined</th><th>Status</th><th></th></tr>
          <?php foreach ($list as $u) { ?>
            <tr class="click" onclick="window.location='controller_admin.php?cmd=UserDetail&id=<?php echo h($u["user_id"]); ?>'">
              <td class="nowrap"><?php echo h($u["user_id"]); ?></td><td><b><?php echo h($u["name"]); ?></b></td><td><?php echo h($u["email"]); ?></td>
              <td><?php echo h($u["user_type"]); ?></td><td><?php echo h($u["city"]); ?></td><td class="nowrap"><?php echo h(showDate($u["record_datetime"])); ?></td>
              <td><?php echo tag($u["status"]); ?></td>
              <td class="actions"><a class="btn small" href="controller_admin.php?cmd=UserDetail&id=<?php echo h($u["user_id"]); ?>">Open</a></td>
            </tr>
          <?php } ?>
        </table>
        <?php } ?>
