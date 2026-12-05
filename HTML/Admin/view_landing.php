<?php /* ADDED by Moses: the Landing page editor (texts and organiser picture). WHY: the public landing page text is saved in admin_settings, so an admin can change it here without touching code. */ ?>
<?php // ADMIN / view_landing.php (HTML only). Needs: $landing (landing texts), $picture, $errors ?>
<?php function err($errors, $name) { return isset($errors[$name]) ? '<div class="error">' . h($errors[$name]) . "</div>" : ""; } ?>
        <div class="page-head">
          <div><div class="label">Admin</div><h1>Landing page</h1></div>
          <div class="buttons"><a class="btn" href="../Accts/eventhub_landing.php" target="_blank">View landing page</a></div>
        </div>


        <form method="post" action="controller_admin.php" enctype="multipart/form-data" style="max-width:720px">
          <input type="hidden" name="cmd" value="SaveLanding">

          <p class="muted" style="margin-bottom:20px">The banner under the search bar and the Happening soon list fill themselves from the events organisers publish. Everything else on the landing page is edited here.</p>

          <h2 style="margin-bottom:12px">Top of the page</h2>
      <div class="field"><label for="landing_hero_title">Main title</label>
        <input type="text" id="landing_hero_title" name="landing_hero_title" maxlength="100" value="<?php echo h($landing["landing_hero_title"]); ?>"><?php echo err($errors, "landing_hero_title"); ?></div>
      <div class="field"><label for="landing_hero_text">Text under the title</label>
        <input type="text" id="landing_hero_text" name="landing_hero_text" maxlength="100" value="<?php echo h($landing["landing_hero_text"]); ?>"><?php echo err($errors, "landing_hero_text"); ?></div>

          <h2 style="margin:28px 0 12px">Steps</h2>
      <div class="field"><label for="landing_steps_title">Steps heading</label>
        <input type="text" id="landing_steps_title" name="landing_steps_title" maxlength="100" value="<?php echo h($landing["landing_steps_title"]); ?>"><?php echo err($errors, "landing_steps_title"); ?></div>
          <div class="row">
      <div class="field"><label for="landing_step1_title">Step 1 title</label>
        <input type="text" id="landing_step1_title" name="landing_step1_title" maxlength="100" value="<?php echo h($landing["landing_step1_title"]); ?>"><?php echo err($errors, "landing_step1_title"); ?></div>
      <div class="field"><label for="landing_step1_text">Step 1 text</label>
        <input type="text" id="landing_step1_text" name="landing_step1_text" maxlength="100" value="<?php echo h($landing["landing_step1_text"]); ?>"><?php echo err($errors, "landing_step1_text"); ?></div>
          </div>
          <div class="row">
      <div class="field"><label for="landing_step2_title">Step 2 title</label>
        <input type="text" id="landing_step2_title" name="landing_step2_title" maxlength="100" value="<?php echo h($landing["landing_step2_title"]); ?>"><?php echo err($errors, "landing_step2_title"); ?></div>
      <div class="field"><label for="landing_step2_text">Step 2 text</label>
        <input type="text" id="landing_step2_text" name="landing_step2_text" maxlength="100" value="<?php echo h($landing["landing_step2_text"]); ?>"><?php echo err($errors, "landing_step2_text"); ?></div>
          </div>
          <div class="row">
      <div class="field"><label for="landing_step3_title">Step 3 title</label>
        <input type="text" id="landing_step3_title" name="landing_step3_title" maxlength="100" value="<?php echo h($landing["landing_step3_title"]); ?>"><?php echo err($errors, "landing_step3_title"); ?></div>
      <div class="field"><label for="landing_step3_text">Step 3 text</label>
        <input type="text" id="landing_step3_text" name="landing_step3_text" maxlength="100" value="<?php echo h($landing["landing_step3_text"]); ?>"><?php echo err($errors, "landing_step3_text"); ?></div>
          </div>
          <div class="row">
      <div class="field"><label for="landing_step4_title">Step 4 title</label>
        <input type="text" id="landing_step4_title" name="landing_step4_title" maxlength="100" value="<?php echo h($landing["landing_step4_title"]); ?>"><?php echo err($errors, "landing_step4_title"); ?></div>
      <div class="field"><label for="landing_step4_text">Step 4 text</label>
        <input type="text" id="landing_step4_text" name="landing_step4_text" maxlength="100" value="<?php echo h($landing["landing_step4_text"]); ?>"><?php echo err($errors, "landing_step4_text"); ?></div>
          </div>

          <h2 style="margin:28px 0 12px">Organiser section</h2>
      <div class="field"><label for="landing_org_title">Heading</label>
        <input type="text" id="landing_org_title" name="landing_org_title" maxlength="100" value="<?php echo h($landing["landing_org_title"]); ?>"><?php echo err($errors, "landing_org_title"); ?></div>
      <div class="field"><label for="landing_org_text">Text</label>
        <input type="text" id="landing_org_text" name="landing_org_text" maxlength="100" value="<?php echo h($landing["landing_org_text"]); ?>"><?php echo err($errors, "landing_org_text"); ?></div>
      <div class="field"><label for="landing_org_button">Button words</label>
        <input type="text" id="landing_org_button" name="landing_org_button" maxlength="100" value="<?php echo h($landing["landing_org_button"]); ?>"><?php echo err($errors, "landing_org_button"); ?></div>
          <div class="field"><label for="picture">Picture</label>
            <?php if ($picture !== "") { ?><img src="../<?php echo h($picture); ?>" alt="" style="display:block;width:100%;max-width:320px;border-radius:4px;margin-bottom:10px"><?php } ?>
            <input type="file" id="picture" name="picture" accept="image/*">
            <div class="hint">JPG, PNG, GIF or WEBP, under 5 MB. Leave empty to keep the current picture.</div><?php echo err($errors, "picture"); ?></div>

          <button class="btn primary" type="submit">Save landing page</button>
        </form>
