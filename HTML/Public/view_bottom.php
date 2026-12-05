<?php // PUBLIC / view_bottom.php : footer of every customer page. Owner: Sasha. (Moses's marked edits: logo, CSRF include) ?>
  </main>

  <footer>
    <div class="wrap">
      <div class="footer-grid">
        <div class="footer-brand"><a class="brand" href="../Accts/eventhub_landing.php"><img src="../Images/brand/logo-full.svg" alt="EventHub" style="height:30px;width:auto;display:block"></a><p>Events and tickets, simply. Make room for more of what you love.</p></div>
        <div class="footer-col"><h4>Discover</h4>
          <a href="controller_public.php?cmd=Events&category=Concert">Concerts</a>
          <a href="controller_public.php?cmd=Events&category=Sport">Sport</a>
          <a href="controller_public.php?cmd=Events&category=Theatre">Theatre</a>
          <a href="controller_public.php?cmd=Events&category=Conference">Conferences</a>
          <a href="controller_public.php?cmd=MyTickets">My tickets</a></div>
        <div class="footer-col"><h4>Organisers</h4>
          <a href="../Organiser/controller_organiser.php?cmd=CreateEvent">Create an event</a>
          <a href="../Organiser/controller_organiser.php?cmd=MyEvents">My events</a></div>
        <div class="footer-col"><h4>About us</h4><a href="#">About</a><a href="#">Help centre</a><a href="#">Terms</a><a href="#">Privacy</a></div>
      </div>
      <div class="copyright"><span>&copy; 2026 EventHub. All rights reserved.</span><span>Made for nights worth remembering.</span></div>
    </div>
  </footer>

  <?php include "../Connect/views/view_notice.php"; ?>

  <script>
    // small menu on phones
    var toggle = document.getElementById("menuToggle");
    if (toggle) { toggle.addEventListener("click", function () { document.getElementById("mainNav").classList.toggle("open"); }); }

    // the account drop-down
    var profileBtn = document.getElementById("profileBtn");
    var profileDropdown = document.getElementById("profileDropdown");
    if (profileBtn) {
      profileBtn.addEventListener("click", function (e) { e.stopPropagation(); profileDropdown.hidden = !profileDropdown.hidden; });
      document.addEventListener("click", function () { profileDropdown.hidden = true; });
    }
  </script>
  <?php include "../Connect/views/view_csrf.php"; ?>
</body>
</html>
