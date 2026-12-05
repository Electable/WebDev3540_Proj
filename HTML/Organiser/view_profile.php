<?php // ORGANISER / view_profile.php  (HTML only). Needs: $user, $errors
function perr($errors, $name) {
    return isset($errors[$name]) ? '<div class="error">' . h($errors[$name]) . "</div>" : "";
}
?>
    <div class="page-head">
      <div>
        <div class="label">Organiser</div>
        <h1>Profile</h1>
      </div>
    </div>

    <form method="post" action="controller_organiser.php" style="max-width:560px">
      <input type="hidden" name="cmd" value="SaveProfile">
      <div class="field"><label>Organiser ID</label><input type="text" value="<?php echo h($user["user_id"]); ?>" disabled></div>
      <div class="field"><label>Email</label><input type="text" value="<?php echo h($user["email"]); ?>" disabled>
        <div class="hint">The email is your login. Ask an admin to change it.</div></div>
      <div class="field"><label for="name">Organiser name</label>
        <input type="text" id="name" name="name" maxlength="50" value="<?php echo h($user["name"]); ?>"><?php echo perr($errors, "name"); ?></div>
      <div class="row">
        <div class="field"><label for="phone">Phone</label>
          <input type="text" id="phone" name="phone" maxlength="20" value="<?php echo h($user["phone"]); ?>"><?php echo perr($errors, "phone"); ?></div>
        <div class="field"><label for="city">City</label>
          <input type="text" id="city" name="city" maxlength="40" value="<?php echo h($user["city"]); ?>"><?php echo perr($errors, "city"); ?></div>
      </div>
      <p class="muted small">Member since <?php echo h(showDate($user["record_datetime"])); ?></p>
      <button class="btn primary" type="submit" style="margin-top:16px">Save profile</button>
    </form>
