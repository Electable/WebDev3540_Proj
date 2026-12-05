<?php /* ADDED by Moses: the Events page with status filter, Unpublish and Cancel. WHY: an admin must be able to take down an event that breaks the rules. */ ?>
<?php // ADMIN / view_events.php (HTML only). Needs: $list, $status ?>
        <div class="page-head"><div><div class="label">Admin</div><h1>Events</h1></div></div>

        <div class="tabs">
          <?php foreach (["" => "All", "Pending" => "Review", "Published" => "Published", "Draft" => "Draft", "Rejected" => "Rejected", "Cancelled" => "Cancelled"] as $value => $text) { ?>
            <a href="controller_admin.php?cmd=Events&status=<?php echo $value; ?>"<?php echo ($value === $status) ? ' class="active"' : ""; ?>><?php echo $text; ?></a>
          <?php } ?>
        </div>

        <?php if (count($list) === 0) { ?><div class="empty">No events here.</div><?php } else { ?>
        <table>
          <tr><th>Event</th><th>Organiser</th><th>Date</th><th>Sold</th><th>Sales</th><th>Status</th><th></th></tr>
          <?php foreach ($list as $e) { ?>
            <tr>
              <td><b><?php echo h($e["title"]); ?></b></td>
              <td><a href="controller_admin.php?cmd=UserDetail&id=<?php echo h($e["organiser_id"]); ?>"><u><?php echo h($e["organiser"]); ?></u></a></td>
              <td class="nowrap"><?php echo h(showDate($e["event_date"])); ?></td>
              <td><?php echo (int) $e["sold"]; ?>/<?php echo (int) $e["capacity"]; ?></td>
              <td><?php echo h(money($e["revenue"])); ?></td>
              <td><?php echo tag(eventLabel($e["status"], $e["event_date"])); ?></td>
              <td class="actions"><div class="btns">
                <?php if ($e["status"] === "Pending") { ?><a class="btn small primary" href="controller_admin.php?cmd=Approvals">Review</a><?php } ?>
                <?php $upcoming = ($e["event_date"] >= date("Y-m-d")); ?>
                <?php if ($e["status"] === "Published" && $upcoming) { ?>
                  <form method="post" action="controller_admin.php" data-confirm="Unpublish this event? It goes back to a draft and customers cannot see it.">
                    <input type="hidden" name="cmd" value="EventAction"><input type="hidden" name="what" value="Unpublish"><input type="hidden" name="event_id" value="<?php echo h($e["event_id"]); ?>">
                    <button class="btn small" type="submit">Unpublish</button></form>
                <?php } ?>
                <?php if ($e["status"] !== "Cancelled" && $upcoming) { ?>
                  <form method="post" action="controller_admin.php" data-confirm="Cancel this event?">
                    <input type="hidden" name="cmd" value="EventAction"><input type="hidden" name="what" value="Cancel"><input type="hidden" name="event_id" value="<?php echo h($e["event_id"]); ?>">
                    <button class="btn small danger" type="submit">Cancel</button></form>
                <?php } ?>
              </div></td>
            </tr>
          <?php } ?>
        </table>
        <?php } ?>
