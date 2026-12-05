<?php
// PUBLIC / view_event.php (HTML only). Owner: Sasha. Needs: $event, $tiers, $speakers
// The look of this page comes from the organiser: banner headline and tagline, two colours, the speakers.
// Layout (in the spirit of a conference landing page): banner, date band, about, speakers, tickets.
$main  = goodColour($event["theme_main"] ?? "", "#ed626b");
$dark  = goodColour($event["theme_dark"] ?? "", "#171615");
$onMain = onColour($main);
$headline = ($event["headline"] ?? "") !== "" ? $event["headline"] : $event["title"];
$cover = coverUrl($event["event_id"]);
$lineup = ($event["lineup_title"] ?? "") !== "" ? $event["lineup_title"] : "Who's coming";
$seats_url = "../Public/controller_public.php?cmd=Seats&id=" . $event["event_id"];
$signed_in = isset($_SESSION["user_id"]);
// guests are sent to sign in first and come back to the seats
$buy_url = $signed_in ? "controller_public.php?cmd=Seats&id=" . $event["event_id"]
                      : "../Accts/eventhub_signIn.php?next=" . urlencode($seats_url);
?>
    <div class="ev" style="--ev-main:<?php echo $main; ?>;--ev-dark:<?php echo $dark; ?>;--ev-on-main:<?php echo $onMain; ?>">

      <section class="wrap"><a class="workflow-back" href="controller_public.php?cmd=Events" style="display:inline-block;text-decoration:none;margin-top:18px">&larr; Back to events</a></section>

      <!-- BANNER: the cover picture under a shade of the dark colour -->
      <section class="ev-hero"<?php echo ($cover !== "") ? ' style="background-image:linear-gradient(180deg,' . $dark . 'b3 0%,' . $dark . '66 45%,' . $dark . 'e6 100%),url(\'../' . h($cover) . '\')"' : ""; ?>>
        <div class="ev-hero-in">
          <span class="ev-eyebrow"><?php echo h($event["category"]); ?></span>
          <h1><?php echo h($headline); ?></h1>
          <?php if (($event["tagline"] ?? "") !== "") { ?><p><?php echo h($event["tagline"]); ?></p><?php } ?>
          <?php if (count($tiers) > 0 && (int) $event["left_count"] > 0) { ?><a class="ev-btn" href="#tickets">Get tickets</a><?php } ?>
        </div>
      </section>

      <!-- DATE BAND: the main colour -->
      <section class="ev-band">
        <strong><?php echo h(strtoupper(date("D j M Y", strtotime($event["event_date"])))); ?><?php echo $event["start_time"] ? " &middot; " . h(date("g:i A", strtotime($event["start_time"]))) : ""; ?></strong>
        <span><?php echo h($event["venue"]); ?><?php if (stripos($event["venue"], $event["city"]) === false) { echo " &middot; " . h($event["city"]); } ?></span>
      </section>

      <!-- ABOUT THIS EVENT: the organiser's description on the left, the key facts on the right -->
      <section class="wrap ev-about" id="about">
        <div class="ev-about-text">
          <span class="ev-label">About this event</span>
          <h2><?php echo h($event["title"]); ?></h2>
          <?php if (trim((string) $event["description"]) !== "") { ?>
            <p><?php echo nl2br(h($event["description"])); ?></p>
          <?php } else { ?>
            <p class="ev-empty">The organiser has not added a description yet.</p>
          <?php } ?>
        </div>
        <aside class="ev-facts">
          <div><small>Date</small><strong><?php echo h(date("l, j F Y", strtotime($event["event_date"]))); ?></strong></div>
          <?php if ($event["start_time"]) { ?><div><small>Starts</small><strong><?php echo h(date("g:i A", strtotime($event["start_time"]))); ?></strong></div><?php } ?>
          <div><small>Venue</small><strong><?php echo h($event["venue"]); ?></strong></div>
          <div><small>City</small><strong><?php echo h($event["city"]); ?></strong></div>
          <div><small>Category</small><strong><?php echo h($event["category"]); ?></strong></div>
          <div><small>Hosted by</small><strong><?php echo h($event["organiser"]); ?></strong></div>
        </aside>
      </section>

      <!-- SPEAKERS / HEADLINERS (only when the organiser added some) -->
      <?php if (count($speakers) > 0) { ?>
      <section class="wrap ev-lineup">
        <h2><?php echo h($lineup); ?></h2>
        <div class="ev-people">
          <?php foreach ($speakers as $sp) { $photo = speakerPhoto($sp["speaker_id"]); ?>
            <article class="ev-person">
              <?php if ($photo !== "") { ?><img src="../<?php echo h($photo); ?>" alt="<?php echo h($sp["name"]); ?>">
              <?php } else { ?><div class="ev-initial"><?php echo h(strtoupper(mb_substr($sp["name"], 0, 1))); ?></div><?php } ?>
              <div class="ev-person-info">
                <div><b><?php echo h($sp["name"]); ?></b><small><?php echo h($sp["role"]); ?></small></div>
              </div>
            </article>
          <?php } ?>
        </div>
      </section>
      <?php } ?>

      <!-- TICKETS: one small card per ticket type. Click a card to pick seats for that type (guests sign in first). -->
      <section class="wrap ev-tickets" id="tickets">
        <h2>Choose your ticket</h2>
        <?php if (count($tiers) === 0) { ?>
          <p class="ev-note">Tickets for this event are not on sale right now.</p>
        <?php } else { ?>
          <div class="ev-tiers">
            <?php foreach ($tiers as $t) {
                $ok = ($t["left"] > 0);
                $tier_seats = "../Public/controller_public.php?cmd=Seats&id=" . $event["event_id"] . "&tier=" . $t["tier_id"];
                $tier_url = $signed_in ? "controller_public.php?cmd=Seats&id=" . $event["event_id"] . "&tier=" . $t["tier_id"]
                                       : "../Accts/eventhub_signIn.php?next=" . urlencode($tier_seats);
                $tag = $ok ? "a" : "div";
                $blurb = ($t["blurb"] ?? "") !== "" ? $t["blurb"] : ($ok ? (int) $t["left"] . " tickets left" : "Sold out");
                $perks = array_slice(array_filter(array_map("trim", explode("\n", (string) ($t["perks"] ?? "")))), 0, 6); ?>
              <<?php echo $tag; ?> class="ev-tier<?php echo $ok ? "" : " out"; ?>"<?php echo $ok ? ' href="' . h($tier_url) . '"' : ""; ?>>
                <span class="ev-tier-top"<?php echo ($cover !== "") ? ' style="background-image:linear-gradient(180deg,' . $dark . '55 0%,' . $dark . 'd9 100%),url(\'../' . h($cover) . '\')"' : ""; ?>>
                  <span class="ev-tier-name"><?php echo h($t["name"]); ?></span>
                  <span class="ev-price"><?php echo ((float) $t["price"] == 0) ? "Free" : h(money($t["price"])); ?></span>
                </span>
                <span class="ev-blurb"><?php echo h($blurb); ?></span>
                <span class="ev-pick"><?php echo $ok ? "Choose seats" : "Sold out"; ?></span>
                <?php if (count($perks) > 0) { ?>
                  <span class="ev-perks"><?php foreach ($perks as $pk) { ?><span><?php echo h($pk); ?></span><?php } ?></span>
                <?php } ?>
              </<?php echo $tag; ?>>
            <?php } ?>
          </div>
          <?php if (!$signed_in) { ?><p class="ev-note">You will be asked to sign in before choosing seats.</p><?php } ?>
        <?php } ?>
      </section>
    </div>
