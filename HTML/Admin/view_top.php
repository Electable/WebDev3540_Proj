<?php /* ADDED by Moses: the page frame: sidebar menu, top bar, message pop-up trigger. WHY: one shared frame keeps all Admin pages looking the same. */ ?>
<?php
// ADMIN / view_top.php : the top of every Admin page (sidebar and top bar).
// Needs: $page_title, $active (name of the current menu item), $msg
$menu = [
    "Overview" => "Overview", "Events" => "Events", "Orders" => "Orders", "Users" => "Users",
    "Payouts" => "Payouts", "Reports" => "Reports", "Settings" => "Settings", "Audit" => "Audit log"
];
$words = explode(" ", trim($_SESSION["name"]));
$initials = strtoupper(substr($words[0], 0, 1) . (count($words) > 1 ? substr(end($words), 0, 1) : ""));
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?php echo h($page_title); ?> - EventHub Admin</title>
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Gloock&family=Inter:wght@400;600&display=swap">
  <link rel="stylesheet" href="../Styles/eventhub_admin_organiser.css?v=8">
<link rel="icon" type="image/svg+xml" href="../Images/brand/logo-mark.svg">
</head>
<body>
  <div class="admin">
    <aside class="sidebar">
      <a class="brand" href="controller_admin.php?cmd=Overview"><img src="../Images/brand/logo-full.svg" alt="EventHub" style="height:28px;width:auto;display:block"> <span class="pill">ADMIN</span></a>
      <nav>
        <?php $n = 0; foreach ($menu as $cmdName => $text) { $n++; ?>
          <a href="controller_admin.php?cmd=<?php echo $cmdName; ?>"<?php echo ($cmdName === $active) ? ' class="active"' : ""; ?>><?php echo h($text); ?><span class="num"><?php echo str_pad($n, 2, "0", STR_PAD_LEFT); ?></span></a>
        <?php } ?>
      </nav>
      <div class="bottom">
        <a href="controller_admin.php?cmd=Approvals">Event approvals<?php echo ($pending_count > 0) ? " (" . $pending_count . ")" : ""; ?></a>
        <a href="../Connect/logout.php?r=Admin">Log out</a>
      </div>
    </aside>

    <div class="admin-right">
      <div class="topbar">
        <form method="get" action="controller_admin.php" style="flex:1;display:flex">
          <input type="hidden" name="cmd" value="Orders">
          <input type="text" name="q" placeholder="Search orders by number, customer or event">
        </form>
        <div class="menu-wrap">
          <button class="avatar" id="avatar-btn" type="button" title="Account menu"><?php echo h($initials); ?></button>
          <div class="menu" id="avatar-menu" hidden>
            <div class="menu-top"><b><?php echo h($_SESSION["name"]); ?></b><span><?php echo h($_SESSION["user_id"]); ?></span></div>
            <a href="../Connect/logout.php?r=Admin" class="logout">Log out</a>
          </div>
        </div>
      </div>

      <main class="admin-main" id="main">
