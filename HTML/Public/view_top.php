<?php
// PUBLIC / view_top.php : the head and the top bar of every customer page. Owner: Sasha.
// Needs: $page_title, $active (the nav word that is highlighted)
$type  = $_SESSION["user_type"] ?? "";
$uname = $_SESSION["name"] ?? "";
$initial = strtoupper(substr($uname, 0, 1));
// CHANGED by Moses: same links as the landing page. Guests: Events, How it works, For organisers.
// Customers also get My tickets, organisers get My events.
$links = ["Discover" => ["controller_public.php?cmd=Events", "Events"]];
if ($type === "") {
    $links["How"]        = ["../Accts/eventhub_landing.php#how", "How it works"];
    $links["Organisers"] = ["../Accts/eventhub_landing.php#becomeOrganiser", "For organisers"];
} elseif ($type === "Customer") {
    $links["Tickets"]    = ["controller_public.php?cmd=MyTickets", "My tickets"];
} elseif ($type === "Organiser") {
    $links["MyEvents"]   = ["../Organiser/controller_organiser.php?cmd=MyEvents", "My events"];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?php echo h($page_title); ?> - EventHub</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Gloock&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="../Styles/eventhub_public.css?v=20">
<link rel="icon" type="image/svg+xml" href="../Images/brand/logo-mark.svg">
</head>
<body>
  <header class="wrap topbar">
    <a class="brand" href="../Accts/eventhub_landing.php"><img src="../Images/brand/logo-full.svg" alt="EventHub" style="height:30px;width:auto;display:block"></a>
    <button class="menu-toggle" id="menuToggle" type="button" aria-label="Toggle navigation">&#9776;</button>
    <nav id="mainNav" aria-label="Main navigation">
      <?php foreach ($links as $name => $l) { ?>
        <a href="<?php echo h($l[0]); ?>"<?php echo ($name === $active) ? ' class="on"' : ""; ?>><?php echo h($l[1]); ?></a>
      <?php } ?>
    </nav>
    <div class="nav-actions">
      <?php if ($type === "") { ?>
        <a class="pill dark" href="../Accts/eventhub_signup.php">Create Account</a>
        <a class="pill" href="../Accts/eventhub_signIn.php">Sign in</a>
      <?php } else { ?>
        <div class="profile-menu">
          <button class="profile-btn" id="profileBtn" type="button" aria-label="Account menu"><span><?php echo h($initial); ?></span></button>
          <div class="profile-dropdown" id="profileDropdown" hidden>
            <?php if ($type === "Customer") { ?>
              <a href="controller_public.php?cmd=MyTickets">My tickets</a>
            <?php } elseif ($type === "Organiser") { ?>
              <a href="../Organiser/controller_organiser.php?cmd=MyEvents">My events</a>
            <?php } else { ?>
              <a href="../Admin/controller_admin.php?cmd=Overview">Admin</a>
            <?php } ?>
            <a href="../Connect/logout.php?r=Customer">Sign out</a>
          </div>
        </div>
      <?php } ?>
    </div>
  </header>

  <main>
