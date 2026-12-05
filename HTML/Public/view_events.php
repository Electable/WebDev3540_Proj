<?php // PUBLIC / view_events.php (HTML only). Owner: Sasha. Needs: $list, $word, $category, $city, $when ?>
    <section class="wrap workflow-page">
      <div class="page-top"><span class="eyebrow">THE GOOD STUFF</span><h1>Discover events<span style="color:var(--coral)">.</span></h1><p>Find concerts, sport, theatre and experiences happening around you.</p></div>

      <form class="filter-panel" method="get" action="controller_public.php">
        <input type="hidden" name="cmd" value="Events">
        <label>Keyword<input name="word" type="search" placeholder="Search event name" value="<?php echo h($word); ?>"></label>
        <label>Category
          <select name="category">
            <option value="">Any category</option>
            <?php foreach ($CATEGORIES as $c) { ?><option value="<?php echo h($c); ?>"<?php echo ($category === $c) ? " selected" : ""; ?>><?php echo h($c); ?></option><?php } ?>
          </select></label>
        <label>Location<input name="city" type="text" placeholder="Any city" value="<?php echo h($city); ?>"></label>
        <button class="search-button" type="submit">Search</button>
      </form>

      <div class="workflow-count"><span><?php echo count($list); ?> event<?php echo (count($list) === 1) ? "" : "s"; ?> found</span><span>Sorted by date</span></div>

      <?php if (count($list) === 0) { ?>
        <div class="empty-box">No events match those filters.</div>
      <?php } else { ?>
        <div class="workflow-grid">
          <?php foreach ($list as $e) { ?>
            <article class="workflow-card">
              <?php echo artBox($e); ?>
              <div class="event-info">
                <div class="event-date"><?php echo h(niceDate($e["event_date"], $e["start_time"])); ?> &middot; <?php echo h($e["venue"]); ?></div>
                <h3 class="event-title"><?php echo h($e["title"]); ?></h3>
                <div class="event-bottom"><span class="price"><?php echo priceText($e); ?></span><a class="ticket-btn" href="controller_public.php?cmd=Event&id=<?php echo h($e["event_id"]); ?>">View event</a></div>
              </div>
            </article>
          <?php } ?>
        </div>
      <?php } ?>
    </section>
