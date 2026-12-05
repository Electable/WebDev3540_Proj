  </main>

  <?php include "../Connect/views/view_confirm.php"; ?>
  <?php include "../Connect/views/view_notice.php"; ?>
  <script>
    // open and close the account menu
    var button = document.getElementById("avatar-btn");
    var menu = document.getElementById("avatar-menu");
    button.onclick = function (e) { e.stopPropagation(); menu.hidden = !menu.hidden; };
    document.onclick = function (e) { if (!menu.contains(e.target)) menu.hidden = true; };
  </script>
  <?php include "../Connect/views/view_csrf.php"; ?>
</body>
</html>
