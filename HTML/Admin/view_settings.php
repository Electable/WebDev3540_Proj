<?php /* ADDED by Moses: the Settings page (edit values, add a setting). WHY: lets an admin change platform settings stored in admin_settings. */ ?>
<?php // ADMIN / view_settings.php (HTML only). Needs: $list (rows of admin_settings) ?>
        <div class="page-head"><div><div class="label">Admin</div><h1>Settings</h1></div></div>

        <form method="post" action="controller_admin.php" style="max-width:760px">
          <input type="hidden" name="cmd" value="SaveSettings">
          <?php $group = ""; foreach ($list as $s) { ?>
            <?php if (strtolower($s["setting_group"]) !== strtolower($group)) { if ($group !== "") { echo "</div>"; } $group = $s["setting_group"]; ?>
              <div class="card plain" style="margin-bottom:20px"><div class="card-head"><span class="label"><?php echo h($group); ?></span></div>
            <?php } ?>
            <div class="setting">
              <div><div class="name"><?php echo h(ucfirst(str_replace("_", " ", $s["setting_key"]))); ?></div><div class="help"><?php echo h($s["setting_id"]); ?></div></div>
              <div class="control"><input type="text" name="value[<?php echo h($s["setting_id"]); ?>]" maxlength="100" value="<?php echo h($s["setting_value"]); ?>"></div>
            </div>
          <?php } if ($group !== "") { echo "</div>"; } ?>
          <button class="btn primary" type="submit">Save settings</button>
        </form>

        <form method="post" action="controller_admin.php" style="max-width:760px;margin-top:40px">
          <input type="hidden" name="cmd" value="AddSetting">
          <h2 style="margin-bottom:12px">Add a setting</h2>
          <div class="row">
            <div class="field"><label for="group">Group</label><input type="text" id="group" name="group" maxlength="30"></div>
            <div class="field"><label for="key">Key</label><input type="text" id="key" name="key" maxlength="40"></div>
            <div class="field"><label for="value">Value</label><input type="text" id="value" name="value" maxlength="100"></div>
          </div>
          <button class="btn" type="submit">Add setting</button>
        </form>
