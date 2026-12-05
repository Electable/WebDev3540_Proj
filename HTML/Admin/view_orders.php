<?php /* ADDED by Moses: the Orders page with search, status filter and Refund. WHY: support work (refund a customer) needs one place to find an order. */ ?>
<?php // ADMIN / view_orders.php (HTML only). Needs: $list, $q, $status ?>
        <div class="page-head"><div><div class="label">Admin</div><h1>Orders</h1></div></div>

        <form method="get" action="controller_admin.php" class="toolbar">
          <input type="hidden" name="cmd" value="Orders">
          <input type="text" name="q" placeholder="Order number, customer or event" value="<?php echo h($q); ?>">
          <select name="status">
            <?php foreach (["" => "All statuses", "Paid" => "Paid", "Refunded" => "Refunded", "Dispute" => "Dispute"] as $value => $text) { ?>
              <option value="<?php echo $value; ?>"<?php echo ($value === $status) ? " selected" : ""; ?>><?php echo $text; ?></option>
            <?php } ?>
          </select>
          <button class="btn" type="submit">Search</button>
        </form>

        <?php if (count($list) === 0) { ?><div class="empty">No orders match.</div><?php } else { ?>
        <table>
          <tr><th>Order</th><th>Event</th><th>Customer</th><th>Ticket</th><th>Qty</th><th>Total</th><th>Date</th><th>Status</th><th></th></tr>
          <?php foreach ($list as $o) { ?>
            <tr>
              <td class="nowrap"><?php echo h($o["order_id"]); ?></td><td><?php echo h($o["title"]); ?></td>
              <td><a href="controller_admin.php?cmd=UserDetail&id=<?php echo h($o["customer_id"]); ?>"><u><?php echo h($o["customer"]); ?></u></a><br><span class="muted small"><?php echo h($o["email"]); ?></span></td>
              <td><?php echo h($o["tier"]); ?></td><td><?php echo (int) $o["quantity"]; ?></td><td><?php echo h(money($o["total"])); ?></td>
              <td class="nowrap"><?php echo h(showDate($o["order_date"])); ?></td><td><?php echo tag($o["status"]); ?></td>
              <td class="actions">
                <?php if ($o["status"] !== "Refunded") { ?>
                  <form method="post" action="controller_admin.php" data-confirm="Refund order <?php echo h($o["order_id"]); ?>? The tickets go back on sale.">
                    <input type="hidden" name="cmd" value="Refund"><input type="hidden" name="order_id" value="<?php echo h($o["order_id"]); ?>">
                    <button class="btn small" type="submit">Refund</button></form>
                <?php } ?>
              </td>
            </tr>
          <?php } ?>
        </table>
        <?php } ?>
