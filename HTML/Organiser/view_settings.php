<?php // ORGANISER / view_settings.php  (HTML only). Needs: $prefs, $errors, $ZONES, $CATEGORIES
function serr($errors, $name) {
    return isset($errors[$name]) ? '<div class="error">' . h($errors[$name]) . "</div>" : "";
}
?>
    <div class="page-head">
      <div>
        <div class="label">Organiser</div>
        <h1>Settings</h1>
      </div>
    </div>

    <form method="post" action="controller_organiser.php" style="max-width:720px">
      <input type="hidden" name="cmd" value="SavePrefs">
      <div class="card plain"><div class="card-head"><span class="label">Notifications</span></div>
        <div class="setting"><div><div class="name">Order emails</div><div class="help">An email for every new order.</div></div>
          <div class="control"><label class="switch"><input type="checkbox" name="order_emails"<?php echo $prefs["order_emails"] ? " checked" : ""; ?>><span></span></label></div></div>
        <div class="setting"><div><div class="name">Event status emails</div><div class="help">When an admin unpublishes or changes your event.</div></div>
          <div class="control"><label class="switch"><input type="checkbox" name="status_emails"<?php echo $prefs["status_emails"] ? " checked" : ""; ?>><span></span></label></div></div>
        <div class="setting"><div><div class="name">Weekly summary</div><div class="help">Sales summary every Monday.</div></div>
          <div class="control"><label class="switch"><input type="checkbox" name="weekly_summary"<?php echo $prefs["weekly_summary"] ? " checked" : ""; ?>><span></span></label></div></div>
      </div>

      <div class="card plain" style="margin-top:24px"><div class="card-head"><span class="label">Preferences</span></div>
        <div class="setting"><div><div class="name">Time zone</div></div>
          <div class="control"><select name="timezone">
            <?php foreach ($ZONES as $z) { ?><option<?php echo ($prefs["timezone"] === $z) ? " selected" : ""; ?>><?php echo h($z); ?></option><?php } ?>
          </select></div></div>
        <div class="setting"><div><div class="name">Default category</div><div class="help">Used when you create an event.</div></div>
          <div class="control"><select name="default_category"><option value="">None</option>
            <?php foreach ($CATEGORIES as $c) { ?><option<?php echo ($prefs["default_category"] === $c) ? " selected" : ""; ?>><?php echo h($c); ?></option><?php } ?>
          </select></div></div>
      </div>
      <button class="btn primary" type="submit" style="margin-top:16px">Save settings</button>
    </form>

    <form method="post" action="controller_organiser.php" style="max-width:560px;margin-top:40px">
      <input type="hidden" name="cmd" value="SavePassword">
      <h2 style="margin-bottom:12px">Change password</h2>
      <div class="field"><label for="old">Current password</label><input type="password" id="old" name="old"><?php echo serr($errors, "old"); ?></div>
      <div class="field"><label for="new">New password</label><input type="password" id="new" name="new"><div class="hint">At least 8 characters.</div><?php echo serr($errors, "new"); ?></div>
      <div class="field"><label for="again">Repeat new password</label><input type="password" id="again" name="again"><?php echo serr($errors, "again"); ?></div>
      <button class="btn" type="submit">Change password</button>
    </form>
