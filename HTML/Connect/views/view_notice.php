<?php // CONNECT / view_notice.php : the success / error pop-up in the middle of the screen.
// Included at the bottom of every Admin, Organiser and Public page. It shows when:
//   - the page was opened with ?msg=...  (a green tick, or a red X when ?bad=1 is also there)
//   - a page sets $notice_text (always a red X)
//   - a form came back with a list of $errors (red X)
if (!function_exists("h")) { function h($t) { return htmlspecialchars($t); } }
$note_text = $notice_text ?? ($msg ?? "");
$note_bad = isset($notice_text) || isset($_GET["bad"]);
if ($note_text === "" && isset($errors) && is_array($errors) && count($errors) > 0) {
    $note_text = "Please check the fields marked in red and try again.";
    $note_bad = true;
}
if ($note_text !== "") { ?>
  <div class="note-overlay" id="noteOverlay">
    <div class="note-box" role="alertdialog" aria-modal="true" aria-labelledby="noteTitle">
      <div class="note-icon <?php echo $note_bad ? "bad" : "good"; ?>">
        <?php if ($note_bad) { ?>
          <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18" fill="none" stroke="#fff" stroke-width="3" stroke-linecap="round"/></svg>
        <?php } else { ?>
          <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12.5l4.5 4.5L19 7.5" fill="none" stroke="#fff" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/></svg>
        <?php } ?>
      </div>
      <h2 id="noteTitle"><?php echo $note_bad ? "That did not work" : "Success"; ?></h2>
      <p><?php echo h($note_text); ?></p>
      <button type="button" class="note-ok" id="noteOk">OK</button>
    </div>
  </div>
  <script>
    // close on OK, Esc or a click outside; then take ?msg out of the address so a refresh does not show it again
    (function () {
      var overlay = document.getElementById("noteOverlay");
      function close() { overlay.remove(); document.removeEventListener("keydown", onKey); }
      function onKey(e) { if (e.key === "Escape" || e.key === "Enter") { close(); } }
      document.addEventListener("keydown", onKey);
      document.getElementById("noteOk").onclick = close;
      overlay.onclick = function (e) { if (e.target === overlay) { close(); } };
      document.getElementById("noteOk").focus();
      if (window.history && history.replaceState) {
        var url = new URL(window.location.href);
        url.searchParams.delete("msg"); url.searchParams.delete("bad");
        history.replaceState(null, "", url.pathname + url.search);
      }
    })();
  </script>
<?php } ?>
