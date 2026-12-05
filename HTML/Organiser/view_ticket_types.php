<?php
// ORGANISER / view_ticket_types.php  (HTML only). Needs: $event, $tiers, $form, $errors, $edit
function terr($errors, $name) {
    return isset($errors[$name]) ? '<div class="error">' . h($errors[$name]) . "</div>" : "";
}
$editing = ($form["tier_id"] !== "");
?>
    <div class="page-head">
      <div>
        <div class="label"><?php echo h($event["title"]); ?> &middot; capacity <?php echo (int) $event["capacity"]; ?></div>
        <h1>Ticket types</h1>
      </div>
      <div class="buttons"><a class="btn" href="controller_organiser.php?cmd=Dashboard&id=<?php echo h($event["event_id"]); ?>">Back to dashboard</a></div>
    </div>

    <?php if (count($tiers) === 0) { ?>
      <div class="empty">No ticket types yet. Add one below.</div>
    <?php } else { ?>
      <table>
        <tr><th>Name</th><th>Price</th><th>Sold / Total</th><th>On sale</th><th>Visible</th><th></th></tr>
        <?php foreach ($tiers as $t) { ?>
          <tr>
            <td><b><?php echo h($t["name"]); ?></b></td>
            <td><?php echo h(money($t["price"])); ?></td>
            <td><?php echo (int) $t["sold"]; ?> / <?php echo (int) $t["quantity"]; ?></td>
            <td><?php echo h($t["sales_start"] ? showDate($t["sales_start"]) : "Now"); ?> to <?php echo h($t["sales_end"] ? showDate($t["sales_end"]) : "event day"); ?></td>
            <td><?php echo $t["visible"] ? tag("Active") : tag("Draft"); ?></td>
            <td class="actions"><div class="btns">
              <a class="btn small" href="controller_organiser.php?cmd=TicketTypes&id=<?php echo h($event["event_id"]); ?>&edit=<?php echo h($t["tier_id"]); ?>">Edit</a>
              <form method="post" action="controller_organiser.php">
                <input type="hidden" name="cmd" value="ToggleTier"><input type="hidden" name="event_id" value="<?php echo h($event["event_id"]); ?>"><input type="hidden" name="tier_id" value="<?php echo h($t["tier_id"]); ?>">
                <button class="btn small" type="submit"><?php echo $t["visible"] ? "Hide" : "Show"; ?></button></form>
              <form method="post" action="controller_organiser.php" data-confirm="Delete this ticket type?">
                <input type="hidden" name="cmd" value="DeleteTier"><input type="hidden" name="event_id" value="<?php echo h($event["event_id"]); ?>"><input type="hidden" name="tier_id" value="<?php echo h($t["tier_id"]); ?>">
                <button class="btn small danger" type="submit">Delete</button></form>
            </div></td>
          </tr>
        <?php } ?>
      </table>
    <?php } ?>

    <h2 style="margin:32px 0 12px"><?php echo $editing ? "Edit ticket type" : "Add ticket type"; ?></h2>
    <form method="post" action="controller_organiser.php" style="max-width:720px">
      <input type="hidden" name="cmd" value="SaveTier">
      <input type="hidden" name="event_id" value="<?php echo h($event["event_id"]); ?>">
      <input type="hidden" name="tier_id" value="<?php echo h($form["tier_id"]); ?>">
      <div class="field"><label for="name">Name</label>
        <input type="text" id="name" name="name" maxlength="40" value="<?php echo h($form["name"]); ?>"><?php echo terr($errors, "name"); ?></div>
      <div class="row">
        <div class="field"><label for="price">Price (CAD)</label>
          <input type="number" id="price" name="price" min="0" step="0.01" value="<?php echo h($form["price"]); ?>"><?php echo terr($errors, "price"); ?></div>
        <div class="field"><label for="quantity">Tickets</label>
          <input type="number" id="quantity" name="quantity" min="1" value="<?php echo h($form["quantity"]); ?>"><?php echo terr($errors, "quantity"); ?></div>
      </div>
      <div class="row">
        <div class="field"><label for="sales_start">Sales start (optional)</label>
          <input type="date" id="sales_start" name="sales_start" value="<?php echo h($form["sales_start"]); ?>"></div>
        <div class="field"><label for="sales_end">Sales end (optional)</label>
          <input type="date" id="sales_end" name="sales_end" value="<?php echo h($form["sales_end"]); ?>"><?php echo terr($errors, "sales_end"); ?></div>
      </div>
      <div class="field"><label for="blurb">Short line (optional)</label>
        <input type="text" id="blurb" name="blurb" maxlength="80" placeholder="Best view of the stage" value="<?php echo h((string) ($form["blurb"] ?? "")); ?>"><?php echo terr($errors, "blurb"); ?></div>
      <div class="field"><label for="perks">What is included (optional, one item per line)</label>
        <textarea id="perks" name="perks" rows="4" maxlength="400" placeholder="Front-row access&#10;Free drink&#10;Meet and greet"><?php echo h((string) ($form["perks"] ?? "")); ?></textarea>
        <div class="hint">Shown as a checklist on the ticket card, up to 6 lines.</div><?php echo terr($errors, "perks"); ?></div>
      <div style="display:flex;gap:12px">
        <button class="btn primary" type="submit"><?php echo $editing ? "Save changes" : "Add ticket type"; ?></button>
        <?php if ($editing) { ?><a class="btn" href="controller_organiser.php?cmd=TicketTypes&id=<?php echo h($event["event_id"]); ?>">Cancel</a><?php } ?>
      </div>
    </form>
