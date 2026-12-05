<?php /* ADDED by Moses: the Audit log page (search box plus table). WHY: shows the rows from model_audit.php so every admin action can be checked. */ ?>
<?php // ADMIN / view_audit.php (HTML only). Needs: $list, $q ?>
        <div class="page-head"><div><div class="label">Admin</div><h1>Audit log</h1></div></div>

        <form method="get" action="controller_admin.php" class="toolbar">
          <input type="hidden" name="cmd" value="Audit">
          <input type="text" name="q" placeholder="Search action, detail or person" value="<?php echo h($q); ?>">
          <button class="btn" type="submit">Search</button>
        </form>

        <?php if (count($list) === 0) { ?><div class="empty">No entries.</div><?php } else { ?>
        <table>
          <tr><th>When</th><th>Who</th><th>Action</th><th>Detail</th><th>ID</th></tr>
          <?php foreach ($list as $a) { ?>
            <tr><td class="nowrap"><?php echo h($a["record_datetime"]); ?></td><td><?php echo h($a["who"]); ?></td><td><?php echo h($a["action"]); ?></td><td><?php echo h($a["detail"]); ?></td><td class="muted small"><?php echo h($a["audit_id"]); ?></td></tr>
          <?php } ?>
        </table>
        <?php } ?>
