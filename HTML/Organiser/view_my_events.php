<?php // ORGANISER / view_my_events.php  (HTML only). Needs: $list, $tabs, $tab ?>
    <div class="page-head">
      <div>
        <div class="label">Organiser</div>
        <h1>My Events</h1>
      </div>
      <div class="buttons">
        <a class="btn primary" href="controller_organiser.php?cmd=CreateEvent">Create event</a>
      </div>
    </div>

    <div class="tabs">
      <?php foreach ($tabs as $t) { ?>
        <a href="controller_organiser.php?cmd=MyEvents&tab=<?php echo urlencode($t); ?>"<?php echo ($t === $tab) ? ' class="active"' : ""; ?>><?php echo h($t); ?></a>
      <?php } ?>
    </div>

    <?php if (count($list) === 0) { ?>
      <div class="empty">No events here yet. <a href="controller_organiser.php?cmd=CreateEvent"><u>Create one</u></a>.</div>
    <?php } else { ?>
      <table>
        <tr><th>Event</th><th>Category</th><th>Date</th><th>Sold</th><th>Status</th><th></th></tr>
        <?php foreach ($list as $e) { ?>
          <tr class="click" onclick="window.location='controller_organiser.php?cmd=Dashboard&id=<?php echo h($e["event_id"]); ?>'">
            <td><b><?php echo h($e["title"]); ?></b></td>
            <td><?php echo h($e["category"]); ?></td>
            <td class="nowrap"><?php echo h(showDate($e["event_date"])); ?></td>
            <td><?php echo (int) $e["sold"]; ?></td>
            <td><?php echo tag(eventLabel($e["status"], $e["event_date"])); ?></td>
            <td class="actions"><a class="btn small" href="controller_organiser.php?cmd=Dashboard&id=<?php echo h($e["event_id"]); ?>">Open</a></td>
          </tr>
        <?php } ?>
      </table>
    <?php } ?>
