<?php
// ORGANISER / view_top.php : the top of every Organiser page (navigation bar).
// Needs: $page_title, $active (name of the current menu item), $nav_event (event id for the Dashboard / Ticket types links)
$links = [
    "MyEvents"    => ["controller_organiser.php?cmd=MyEvents", "My Events"],
    "CreateEvent" => ["controller_organiser.php?cmd=CreateEvent", "Create event"],
    "Dashboard"   => ["controller_organiser.php?cmd=Dashboard&id=" . $nav_event, "Dashboard"],
    "TicketTypes" => ["controller_organiser.php?cmd=TicketTypes&id=" . $nav_event, "Ticket types"],
    "Seats"       => ["controller_organiser.php?cmd=Seats&id=" . $nav_event, "Seats"]
];
$words = explode(" ", trim($_SESSION["name"]));
$initials = strtoupper(substr($words[0], 0, 1) . (count($words) > 1 ? substr(end($words), 0, 1) : ""));
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?php echo h($page_title); ?> - EventHub Organiser</title>
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Gloock&family=Inter:wght@400;600&display=swap">
  <link rel="stylesheet" href="../Styles/eventhub_admin_organiser.css?v=8">
<link rel="icon" type="image/svg+xml" href="../Images/brand/logo-mark.svg">
</head>
<body>
  <div class="org-nav">
    <a class="brand" href="controller_organiser.php?cmd=MyEvents"><img src="../Images/brand/logo-full.svg" alt="EventHub" style="height:28px;width:auto;display:block"></a>
    <div class="links">
      <?php foreach ($links as $name => $link) { ?>
        <a href="<?php echo h($link[0]); ?>"<?php echo ($name === $active) ? ' class="active"' : ""; ?>><?php echo h($link[1]); ?></a>
      <?php } ?>
    </div>
    <div class="right"><span class="pill brand-pill">ORGANISER</span>
      <div class="menu-wrap">
        <button class="avatar" id="avatar-btn" type="button" title="Account menu"><?php echo h($initials); ?></button>
        <div class="menu" id="avatar-menu" hidden>
          <div class="menu-top"><b><?php echo h($_SESSION["name"]); ?></b><span><?php echo h($_SESSION["user_id"]); ?></span></div>
          <a href="controller_organiser.php?cmd=Profile">Profile</a>
          <a href="controller_organiser.php?cmd=Settings">Settings</a>
          <a href="../Connect/logout.php?r=Organiser" class="logout">Log out</a>
        </div>
      </div>
    </div>
  </div>

  <main class="org-main" id="main">
