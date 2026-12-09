<?php
// ORGANISER / view_event_form.php  (HTML only). Create a new event or edit a draft.
// Needs: $form (field values), $errors (messages by field), $CATEGORIES
$isNew = ($form["event_id"] === "");
function err($errors, $name) {
    return isset($errors[$name]) ? '<div class="error">' . h($errors[$name]) . "</div>" : "";
}
?>
    <div class="page-head">
      <div>
        <div class="label">Organiser</div>
        <h1><?php echo $isNew ? "Create event" : "Edit event"; ?></h1>
      </div>
    </div>


    <form method="post" action="controller_organiser.php" enctype="multipart/form-data" style="max-width:720px">
      <input type="hidden" name="cmd" value="SaveEvent">
      <input type="hidden" name="event_id" value="<?php echo h($form["event_id"]); ?>">

      <div class="field"><label for="title">Event title</label>
        <input type="text" id="title" name="title" maxlength="80" value="<?php echo h($form["title"]); ?>"><?php echo err($errors, "title"); ?></div>

      <div class="row">
        <div class="field"><label for="category">Category</label>
          <select id="category" name="category">
            <option value="">Choose...</option>
            <?php foreach ($CATEGORIES as $c) { ?>
              <option value="<?php echo h($c); ?>"<?php echo ($form["category"] === $c) ? " selected" : ""; ?>><?php echo h($c); ?></option>
            <?php } ?>
          </select><?php echo err($errors, "category"); ?></div>
        <div class="field"><label for="capacity">Total seats (capacity)</label>
          <input type="number" id="capacity" name="capacity" min="1" value="<?php echo h($form["capacity"]); ?>"><?php echo err($errors, "capacity"); ?></div>
      </div>
      <?php /* ADDED by Moses: the organiser shapes the seat map. Rows x seats per row = total seats; changing one updates the others. */ ?>
      <div class="row">
        <div class="field"><label for="seat_rows">Rows</label>
          <input type="number" id="seat_rows" name="seat_rows" min="1" value="<?php echo ($form["capacity"] > 0 && ($form["seats_per_row"] ?? 10) > 0) ? (int) ceil($form["capacity"] / $form["seats_per_row"]) : ""; ?>"></div>
        <div class="field"><label for="seats_per_row">Seats per row (columns)</label>
          <input type="number" id="seats_per_row" name="seats_per_row" min="1" max="50" value="<?php echo h($form["seats_per_row"] ?? 10); ?>"><?php echo err($errors, "seats_per_row"); ?></div>
      </div>
      <p class="muted small" id="seatHint" style="margin:-6px 0 18px">Rows &times; seats per row = total seats. You can change this later on the Seats page.</p>

      <div class="field"><label for="description">Description</label>
        <textarea id="description" name="description" rows="4" maxlength="500"><?php echo h($form["description"]); ?></textarea><?php echo err($errors, "description"); ?></div>

      <div class="row">
        <div class="field"><label for="event_date">Date</label>
          <input type="date" id="event_date" name="event_date" value="<?php echo h($form["event_date"]); ?>"><?php echo err($errors, "event_date"); ?></div>
        <div class="field"><label for="start_time">Start time</label>
          <input type="time" id="start_time" name="start_time" value="<?php echo h(showTime($form["start_time"])); ?>"><?php echo err($errors, "start_time"); ?></div>
      </div>

      <div class="field"><label for="venue">Venue</label>
        <input type="text" id="venue" name="venue" maxlength="80" value="<?php echo h($form["venue"]); ?>"><?php echo err($errors, "venue"); ?></div>

      <?php if ($isNew) { ?>
        <div class="card plain" style="margin:24px 0"><div class="card-head"><span class="label">First ticket type</span></div>
          <div class="card-body">
            <div class="field"><label for="tier_name">Name</label>
              <input type="text" id="tier_name" name="tier_name" maxlength="40" value="<?php echo h($form["tier_name"]); ?>"><?php echo err($errors, "tier_name"); ?></div>
            <div class="row">
              <div class="field"><label for="tier_price">Price (CAD)</label>
                <input type="number" id="tier_price" name="tier_price" min="0" step="0.01" value="<?php echo h($form["tier_price"]); ?>"><?php echo err($errors, "tier_price"); ?></div>
              <div class="field"><label for="tier_qty">Tickets</label>
                <input type="number" id="tier_qty" name="tier_qty" min="1" value="<?php echo h($form["tier_qty"]); ?>"><?php echo err($errors, "tier_qty"); ?></div>
            </div>
            <p class="muted small">You can add more ticket types after saving.</p>
          </div></div>
      <?php } ?>

      <div class="field"><label for="cover">Cover picture</label>
        <?php $cover = ($form["event_id"] !== "") ? coverUrl($form["event_id"]) : ""; if ($cover !== "") { ?>
          <img src="../<?php echo h($cover); ?>" alt="" id="coverPreview" style="display:block;width:100%;max-width:320px;border-radius:12px;margin-bottom:10px">
        <?php } else { ?>
          <img src="" alt="" id="coverPreview" style="display:none;width:100%;max-width:320px;border-radius:12px;margin-bottom:10px">
        <?php } ?>
        <input type="file" id="cover" name="cover" accept="image/*">
        <div class="hint">Required. JPG, PNG, GIF or WEBP, under 5 MB. This is the banner customers see on the event card, the event page and the landing page. If the form shows an error, choose the picture again.</div><?php echo err($errors, "cover"); ?></div>

      <?php // ADDED: event page design (headline, tagline, colours) and speakers. Shown to customers on the public event page. ?>
      <div class="card plain" style="margin:24px 0"><div class="card-head"><span class="label">Event page design</span></div>
        <div class="card-body">
          <div class="field"><label for="headline">Headline</label>
            <input type="text" id="headline" name="headline" maxlength="80" value="<?php echo h((string) ($form["headline"] ?? "")); ?>">
            <div class="hint">Big text over the banner. Leave empty to use the event title.</div><?php echo err($errors, "headline"); ?></div>
          <div class="field"><label for="tagline">Tagline</label>
            <input type="text" id="tagline" name="tagline" maxlength="120" value="<?php echo h((string) ($form["tagline"] ?? "")); ?>">
            <div class="hint">One short line under the headline, for example "Two days of talks, demos and good company."</div><?php echo err($errors, "tagline"); ?></div>

          <div class="field"><label>Colour scheme</label>
            <div id="themes" style="display:flex;flex-wrap:wrap;gap:10px;margin-bottom:12px">
              <?php foreach ($THEMES as $tname => $tc) { ?>
                <button type="button" class="btn theme-pick" data-main="<?php echo $tc[0]; ?>" data-dark="<?php echo $tc[1]; ?>" style="display:flex;align-items:center;gap:8px">
                  <span style="width:26px;height:16px;border-radius:4px;background:linear-gradient(90deg,<?php echo $tc[1]; ?> 50%,<?php echo $tc[0]; ?> 50%)"></span><?php echo h($tname); ?>
                </button>
              <?php } ?>
            </div>
            <div class="row">
              <div class="field"><label for="theme_main">Main colour (date band, buttons, numbers)</label>
                <input type="color" id="theme_main" name="theme_main" value="<?php echo h($form["theme_main"] ?? "#ed626b"); ?>"></div>
              <div class="field"><label for="theme_dark">Dark colour (banner shade, speaker cards)</label>
                <input type="color" id="theme_dark" name="theme_dark" value="<?php echo h($form["theme_dark"] ?? "#171615"); ?>"></div>
            </div>
            <div id="themePreview" style="border-radius:12px;overflow:hidden;max-width:420px">
              <div style="padding:18px;font:700 20px Inter,Arial,sans-serif" id="pvTop">Your headline</div>
              <div style="padding:10px 18px;font:800 14px Inter,Arial,sans-serif" id="pvBand">5 DEC · 7:00 PM</div>
            </div>
          </div>

          <div class="field"><label for="lineup_title">Speakers heading</label>
            <input type="text" id="lineup_title" name="lineup_title" maxlength="60" placeholder="Who's coming" value="<?php echo h((string) ($form["lineup_title"] ?? "")); ?>">
            <?php echo err($errors, "lineup_title"); ?></div>
        </div></div>

      <?php // Speakers and headliners: nothing shows until the organiser presses "Add speaker". With none, the public page has no speakers section. ?>
      <div class="card plain" style="margin:24px 0"><div class="card-head"><span class="label">Speakers and headliners</span></div>
        <div class="card-body">
          <p class="muted small">Optional. Add the artists, speakers or guests people will see on the event page (up to <?php echo (int) $SPEAKER_SLOTS; ?>). The photo is optional too. Without a photo the card shows the first letter of the name. If the form shows an error, choose the photos again.</p>
          <div id="speakerRows">
          <?php foreach ($form["speakers"] as $i => $sp) {
              if (($sp["speaker_id"] ?? "") === "" && ($sp["name"] ?? "") === "") { continue; }      // empty slots are not shown
              $photo = ($sp["speaker_id"] !== "") ? speakerPhoto($sp["speaker_id"]) : "";
              $gone = !empty($sp["remove"]); ?>
            <div class="sp-row" data-i="<?php echo (int) $i; ?>" style="border:1px solid var(--line, #e7e4e1);border-radius:12px;padding:14px;margin-bottom:12px<?php echo $gone ? ";display:none" : ""; ?>">
              <input type="hidden" name="sp_id[<?php echo (int) $i; ?>]" value="<?php echo h($sp["speaker_id"]); ?>">
              <input type="hidden" name="sp_remove[<?php echo (int) $i; ?>]" value="1" class="sp-gone"<?php echo $gone ? "" : " disabled"; ?>>
              <div class="row">
                <div class="field"><label>Name</label><input type="text" name="sp_name[<?php echo (int) $i; ?>]" maxlength="60" value="<?php echo h((string) $sp["name"]); ?>"></div>
                <div class="field"><label>Role</label><input type="text" name="sp_role[<?php echo (int) $i; ?>]" maxlength="60" placeholder="Singer, CEO, Keynote..." value="<?php echo h((string) $sp["role"]); ?>"></div>
              </div>
              <div style="display:flex;align-items:center;gap:14px;flex-wrap:wrap">
                <?php if ($photo !== "") { ?><img src="../<?php echo h($photo); ?>" alt="" style="width:56px;height:56px;object-fit:cover;border-radius:10px"><?php } ?>
                <input type="file" name="sp_photo[<?php echo (int) $i; ?>]" accept="image/*">
                <button type="button" class="btn sp-remove" style="margin-left:auto">Remove</button>
              </div>
              <?php echo err($errors, "sp_" . $i); ?>
            </div>
          <?php } ?>
          </div>
          <button type="button" class="btn" id="addSpeaker">+ Add speaker</button>
        </div></div>

      <div class="buttons" style="display:flex;gap:12px;margin-top:24px">
        <button class="btn" type="submit" name="go" value="draft">Save as draft</button>
        <button class="btn primary" type="submit" name="go" value="submit">Save and publish</button>
      </div>
    </form>

    <script>
      // show the chosen picture before saving
      document.getElementById("cover").addEventListener("change", function () {
        var preview = document.getElementById("coverPreview");
        if (this.files && this.files[0]) {
          preview.src = URL.createObjectURL(this.files[0]);
          preview.style.display = "block";
        }
      });
    </script>
    <script>
      // colour scheme: the buttons fill both colour boxes, and the preview follows them
      var main = document.getElementById("theme_main"), dark = document.getElementById("theme_dark");
      function showTheme() {
        document.getElementById("pvTop").style.background = dark.value;
        document.getElementById("pvTop").style.color = "#fff";
        document.getElementById("pvBand").style.background = main.value;
        document.getElementById("pvBand").style.color = "#111";
      }
      document.querySelectorAll(".theme-pick").forEach(function (b) {
        b.addEventListener("click", function () { main.value = b.dataset.main; dark.value = b.dataset.dark; showTheme(); });
      });

      // speakers: "+ Add speaker" adds an empty row, "Remove" takes it away (a saved speaker is deleted when you save)
      var spBox = document.getElementById("speakerRows"), spMax = <?php echo (int) $SPEAKER_SLOTS; ?>;
      function spFreeIndex() {
        var used = {};
        spBox.querySelectorAll(".sp-row").forEach(function (r) { used[r.dataset.i] = true; });
        for (var i = 0; i < spMax; i++) { if (!used[i]) { return i; } }
        return -1;
      }
      document.getElementById("addSpeaker").addEventListener("click", function () {
        var i = spFreeIndex();
        if (i < 0) { alert("You can add up to " + spMax + " speakers."); return; }
        var row = document.createElement("div");
        row.className = "sp-row"; row.dataset.i = i;
        row.style.cssText = "border:1px solid #e7e4e1;border-radius:12px;padding:14px;margin-bottom:12px";
        row.innerHTML = '<input type="hidden" name="sp_id[' + i + ']" value="">' +
          '<input type="hidden" name="sp_remove[' + i + ']" value="1" class="sp-gone" disabled>' +
          '<div class="row"><div class="field"><label>Name</label><input type="text" name="sp_name[' + i + ']" maxlength="60"></div>' +
          '<div class="field"><label>Role</label><input type="text" name="sp_role[' + i + ']" maxlength="60" placeholder="Singer, CEO, Keynote..."></div></div>' +
          '<div style="display:flex;align-items:center;gap:14px;flex-wrap:wrap"><input type="file" name="sp_photo[' + i + ']" accept="image/*">' +
          '<button type="button" class="btn sp-remove" style="margin-left:auto">Remove</button></div>';
        spBox.appendChild(row);
        row.querySelector("input[type=text]").focus();
      });
      spBox.addEventListener("click", function (e) {
        if (!e.target.classList.contains("sp-remove")) { return; }
        var row = e.target.closest(".sp-row");
        if (row.querySelector("input[name^=sp_id]").value === "") { row.remove(); }          // never saved: just drop it
        else { row.querySelector(".sp-gone").disabled = false; row.style.display = "none"; }   // saved: mark for deletion
      });
      main.addEventListener("input", showTheme); dark.addEventListener("input", showTheme); showTheme();
    
      // ADDED by Moses: keep rows, seats per row and total seats in step with each other
      (function () {
        var rows = document.getElementById("seat_rows"), cols = document.getElementById("seats_per_row"), total = document.getElementById("capacity");
        function fromRowsCols() { var r = parseInt(rows.value, 10), c = parseInt(cols.value, 10); if (r > 0 && c > 0) { total.value = r * c; } }
        function fromTotal() { var t = parseInt(total.value, 10), c = parseInt(cols.value, 10); if (t > 0 && c > 0) { rows.value = Math.ceil(t / c); } }
        rows.addEventListener("input", fromRowsCols); cols.addEventListener("input", fromTotal); total.addEventListener("input", fromTotal);
      })();
    </script>
