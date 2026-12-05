<?php
// ==============================================================
// FILE: eventhub_landing.php
// Home page + single-page customer flow (browse -> details -> seats -> checkout -> confirmation -> my tickets).
// PHP at the top supplies the signed-in user; the rest is HTML, CSS and JavaScript.
// Demo only: events and orders live in the browser (localStorage), not the database.
// Search tags used below: SECTION:, PHP:, CSS:, HTML:, HOME:, VIEW:, JS:, FUNC
// ==============================================================
require_once __DIR__ . '/config.php';

// --- PHP: signed-in user (null for guests) and the letter shown on the avatar button ---
$user = current_user();
// ADDED by Moses: an Admin never sees this public landing page - they go straight to the Admin dashboard.
// WHY: the admin area is their whole zone (own sign-in, own menu); signing out returns them to Admin/login.php.
if ($user && ($user['Role'] ?? '') === 'Admin') redirect('../Admin/controller_admin.php?cmd=Overview');
$initial = $user ? strtoupper(mb_substr($user['Username'], 0, 1)) : '';

// ==============================================================
// PHP: LIVE EVENTS  (CHANGED by Moses - was typed-in sample events)
// Loads the published, upcoming events that organisers created (table `events`),
// each with its lowest visible ticket price. They feed "Happening soon", Browse and Details.
// Events with no visible ticket type are skipped because they cannot be bought.
// ==============================================================
$liveEvents = [];
$st = db()->query("SELECT e.event_id, e.title, e.category, e.event_date, e.start_time, e.venue, e.description, u.city,
        (SELECT MIN(t.price) FROM ticket_types t WHERE t.event_id = e.event_id AND t.visible = 1) AS price_from,
        (SELECT COALESCE(SUM(t.quantity - t.sold), 0) FROM ticket_types t WHERE t.event_id = e.event_id AND t.visible = 1) AS left_count
    FROM events e JOIN users u ON u.user_id = e.organiser_id
    WHERE e.status = 'Published' AND e.event_date >= CURDATE()
    ORDER BY e.event_date, e.start_time LIMIT 60");
foreach ($st->fetchAll() as $e) {
    if ($e['price_from'] === null) continue;
    // cover picture: file named after the event id in ../Images/events/
    $cover = '';
    $found = glob(__DIR__ . '/../Images/events/' . $e['event_id'] . '.*');
    if ($found) $cover = '../Images/events/' . basename($found[0]);
    $liveEvents[] = [
        'id'       => $e['event_id'],
        'name'     => $e['title'],
        'category' => $e['category'],
        'date'     => date('j M', strtotime($e['event_date'])) . ($e['start_time'] ? ' · ' . date('g:i A', strtotime($e['start_time'])) : ''),
        'iso'      => $e['event_date'],
        'venue'    => $e['venue'],
        // CHANGED by Moses: the city is the text after the last comma in the venue ("Rogers Arena, Vancouver"), else the organiser's city
        'location' => (strpos((string)$e['venue'], ',') !== false ? trim(substr(strrchr($e['venue'], ','), 1)) : ($e['city'] ?: 'Kamloops')),
        'price'    => (float)$e['price_from'],
        'left'     => (int)$e['left_count'],
        'art'      => ['Concert'=>'stage','Festival'=>'stage','Theatre'=>'comedy'][$e['category']] ?? 'cup',
        'cover'    => $cover,
        'desc'     => (string)$e['description'],
    ];
}
$homeEvents = array_slice($liveEvents, 0, 6);

// --- PHP: hero banner (ADDED by Moses): up to 5 live events, ones with a cover picture first, in a random order each visit ---
$withCover = []; $noCover = [];
foreach ($liveEvents as $ev) { if ($ev['cover'] !== '') { $withCover[] = $ev; } else { $noCover[] = $ev; } }
shuffle($withCover); shuffle($noCover);
$bannerEvents = array_slice(array_merge($withCover, $noCover), 0, 5);

// --- PHP: numbers and a picture for the organiser sections (ADDED by Moses) ---
$orgStats = [
    'events'     => (int) db()->query("SELECT COUNT(*) FROM events WHERE status = 'Published'")->fetchColumn(),
    'organisers' => (int) db()->query("SELECT COUNT(*) FROM users WHERE user_type = 'Organiser' AND status = 'Active'")->fetchColumn(),
    'tickets'    => (int) db()->query("SELECT COALESCE(SUM(quantity), 0) FROM orders WHERE status <> 'Refunded'")->fetchColumn(),
    'money'      => (float) db()->query("SELECT COALESCE(SUM(total), 0) FROM orders WHERE status <> 'Refunded'")->fetchColumn(),
];
// short number for the stat band: 950, 1.2K, 3.4M, 2.1B (a "+" follows once it is a rounded figure)
function shortNumber($n, $prefix = '') {
    foreach ([1000000000 => 'B', 1000000 => 'M', 1000 => 'K'] as $limit => $unit) {
        if ($n >= $limit) { return $prefix . rtrim(rtrim(number_format($n / $limit, 1), '0'), '.') . $unit . '+'; }
    }
    return $prefix . number_format($n);
}
// --- PHP: the three numbers in the coral band ---
// USE_LIVE_STATS = false shows the PLACEHOLDER marketing figures below (not real data). Set it to true to show the real numbers from the database.
$USE_LIVE_STATS = false;
$bandStats = $USE_LIVE_STATS
    ? ['tickets' => shortNumber($orgStats['tickets']), 'events' => shortNumber($orgStats['events']), 'money' => shortNumber($orgStats['money'], '$')]
    : ['tickets' => '20K', 'events' => '2K', 'money' => '$100M'];
$orgCover = '';
foreach ($liveEvents as $ev) { if ($ev['cover'] !== '') { $orgCover = $ev['cover']; break; } }   // "Happening soon" shows the next six

// --- PHP: where the customer pages live and where "My tickets" / "Start selling" lead ---
$seatsBase = '../Public/controller_public.php?cmd=Seats&id=';
$ticketsUrl = $user ? '../Public/controller_public.php?cmd=MyTickets' : 'eventhub_signIn.php?next=' . urlencode('../Public/controller_public.php?cmd=MyTickets');
?>
<!DOCTYPE html>
<!-- ==============================================================
     HTML: PAGE
     Head (meta, fonts, styles), then header, main views, footer, script
     ============================================================== -->
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="theme-color" content="#ffffff">
  <title>EventHub — Events and Tickets</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Gloock&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
  <style>

    /* ==============================================================
       CSS: DESIGN TOKENS
       Colours, shadow and fonts used everywhere
       ============================================================== */
    :root {
      --ink:#171615; --muted:#77736f; --line:#e7e4e1; --paper:#fff;
      --soft:#f7f6f5; --coral:#ed626b; --orange:#ed626b; --shadow:0 10px 28px rgba(31,24,20,.08);
    }

    /* --- CSS: BASE / RESET --- */
    * { box-sizing:border-box; }
    html { scroll-behavior:smooth; }
    body { margin:0; color:var(--ink); background:var(--paper); font-family:Inter,Arial,sans-serif; }
    button,input,select { font:inherit; }
    button,a { -webkit-tap-highlight-color:transparent; }
    button { cursor:pointer; }

    /* --- CSS: PAGE WIDTH HELPER (.wrap centres content) --- */
    .wrap { width:min(1180px, calc(100% - 64px)); margin:0 auto; }

    /* ==============================================================
       CSS: HEADER & NAVIGATION
       Logo, nav links, pill buttons, mobile menu toggle
       ============================================================== */
    .topbar { height:68px; display:flex; align-items:center; justify-content:space-between; gap:24px; }
    .brand { font-family:Gloock,Georgia,serif; font-size:22px; letter-spacing:-.4px; text-decoration:none; color:var(--ink); white-space:nowrap; }
    nav { display:flex; align-items:center; justify-content:center; gap:30px; }
    nav a { color:#4d4946; font-size:12px; font-weight:500; text-decoration:none; transition:color .2s; white-space:nowrap; }
    nav a:hover { color:var(--coral); }
    .nav-actions { display:flex; align-items:center; gap:10px; }
    .pill { border:1px solid var(--ink); border-radius:99px; padding:11px 20px; font-size:11px; font-weight:700; background:#fff; color:var(--ink); }
    .pill.dark { background:var(--coral); border-color:var(--coral); color:white; }
    .pill.dark:hover { background:#dc505a; border-color:#dc505a; }
    .pill { text-decoration:none; display:inline-block; }
    .pill:hover { transform:translateY(-1px); }
    .menu-toggle { display:none; border:0; background:none; font-size:22px; }

    /* --- CSS: HOME - HERO — Heading and intro text --- */
    .hero { text-align:center; padding:55px 0 42px; }
    .eyebrow { display:inline-block; border:1px solid #efedeb; border-radius:99px; color:#8a8580; font-size:9px; letter-spacing:1.2px; padding:8px 15px; text-transform:uppercase; }
    h1,h2,h3,p { margin-top:0; }
    h1 { font-family:Gloock,Georgia,serif; font-weight:400; font-size:clamp(42px,6.2vw,76px); letter-spacing:-2.5px; line-height:1.04; margin:22px 0 13px; }
    .hero-copy { color:var(--muted); font-size:13px; margin:0 auto 27px; max-width:620px; line-height:1.7; }

    /* ADDED by Moses: faint light-grey New York skyline behind the hero.
       WHY: city feel for the home page. It is a ::before layer of the hero (z-index 0): the heading, search bar AND the
       event carousel (.hero-banner) all sit in front of it. It is as wide as the browser window (100vw, centred) but only
       inside the hero; its base sits on the hero's bottom edge (the line above "Happening soon") and the towers rise to
       a little above the carousel. The mask fades the base so it melts into the page. Picture: Images/landing/nyc-skyline.svg */
    .hero { position:relative; }
    .hero > * { position:relative; z-index:1; }
    .hero::before { content:""; position:absolute; z-index:0; left:50%; bottom:0; width:100vw; transform:translateX(-50%);
      height:calc(clamp(190px,28vw,340px) + clamp(230px,26vw,400px)); background:url(../Images/landing/nyc-skyline.svg) 0 bottom/100vw 100% repeat-x;
      animation:skylineDrift 120s linear infinite;
      -webkit-mask-image:linear-gradient(to top, transparent 0, #000 22%); mask-image:linear-gradient(to top, transparent 0, #000 22%); pointer-events:none; }
    /* ADDED by Moses: the skyline drifts slowly from right to left, forever. The picture's left and right edges match, so the
       loop has no visible jump. Visitors who ask their device for less motion get it standing still. */
    @keyframes skylineDrift { from { background-position-x:0; } to { background-position-x:-100vw; } }
    @media (prefers-reduced-motion: reduce) { .hero::before { animation:none; } }
    .hero-top { position:relative; }
    body { overflow-x:clip; }
    /* --- CSS: HOME - HERO SEARCH BAR --- */
    .searchbar { width:min(820px,100%); margin:0 auto 34px; display:grid; grid-template-columns:1.2fr 1fr 1fr auto; gap:4px; padding:6px; border-radius:99px; background:#f7f6f6; box-shadow:0 7px 22px rgba(0,0,0,.055); text-align:left; }
    .search-field { min-width:0; display:flex; flex-direction:column; justify-content:center; padding:7px 17px; border-right:1px solid #e8e5e3; }
    .search-field label { color:#8d8884; font-size:8px; text-transform:uppercase; letter-spacing:.7px; margin-bottom:4px; }
    .search-field input,.search-field select { border:0; outline:0; background:transparent; color:#292624; font-size:11px; width:100%; min-width:0; }
    .search-field input::placeholder { color:#55504d; opacity:1; }
    .search-button { align-self:center; border:0; border-radius:99px; background:var(--coral); color:white; padding:14px 27px; font-size:11px; font-weight:700; min-width:96px; transition:background .2s,transform .2s; }
    .search-button:hover { background:#dc505a; transform:translateY(-1px); }

    /* --- CSS: DECORATIVE STRIPE ARTWORK (hero + organiser section) --- */
    .stripe-art { position:relative; overflow:hidden; border-radius:16px; background:
      repeating-linear-gradient(90deg,rgba(132,75,56,.17) 0 3px,rgba(255,231,212,.38) 6px 10px,rgba(255,247,233,.5) 13px 17px,rgba(176,111,84,.15) 20px 24px),
      linear-gradient(105deg,#d89c80,#f4c7a9 48%,#dc9c80); }
    .stripe-art:after { content:""; position:absolute; inset:0; background:repeating-linear-gradient(90deg,transparent 0 12px,rgba(255,255,255,.2) 14px 17px,transparent 21px 29px); filter:blur(3px); }
    /* ADDED by Moses: hero carousel of live events */
    .hero-banner { position:relative; width:100%; height:clamp(190px,28vw,340px); border-radius:16px; overflow:hidden; background:#e9d3c3; margin-top:6px; }
    .banner-slide { position:absolute; inset:0; opacity:0; transition:opacity .9s ease; display:block; color:#fff; text-decoration:none; }
    .banner-slide.on { opacity:1; z-index:1; }
    .banner-art { position:absolute; inset:0; }
    .banner-art.stage { background:radial-gradient(ellipse at 50% 0%,rgba(255,145,65,.45),transparent 48%),repeating-linear-gradient(90deg,#351e35 0 4px,#713b45 7px,#d66a31 13px,#3d2444 19px); }
    .banner-art.cup { background:repeating-linear-gradient(90deg,rgba(142,80,57,.15) 0 4px,rgba(255,224,202,.5) 8px 13px,rgba(255,244,227,.55) 17px 22px),linear-gradient(120deg,#d9a087,#f4c5a8); }
    .banner-art.comedy { background:radial-gradient(ellipse at 45% 35%,#fa9acb 0,#e65ca7 55%,#c83c91 100%); }
    .banner-caption { position:absolute; left:0; right:0; bottom:0; padding:60px 28px 22px; text-align:left; background:linear-gradient(transparent,rgba(0,0,0,.72)); }
    .banner-caption small { display:block; font-size:11px; font-weight:700; letter-spacing:1px; text-transform:uppercase; opacity:.9; margin-bottom:6px; }
    .banner-caption strong { font:400 clamp(24px,3.4vw,40px)/1.05 Gloock,Georgia,serif; }
    .banner-dots { position:absolute; right:20px; bottom:20px; z-index:2; display:flex; gap:7px; }
    .banner-dots span { width:8px; height:8px; border-radius:50%; background:rgba(255,255,255,.5); cursor:pointer; }
    .banner-dots span.on { background:#fff; }
    .hero-art { height:clamp(150px,22vw,275px); width:100%; }

    /* --- CSS: SECTION HEADINGS --- */
    .section { padding:54px 0 58px; border-top:1px solid #f0eeec; }
    .section-head { display:flex; justify-content:space-between; align-items:end; gap:20px; margin-bottom:23px; }
    .kicker { color:#aaa39d; font-size:9px; text-transform:uppercase; letter-spacing:1.1px; margin-bottom:10px; }
    h2 { font-family:Gloock,Georgia,serif; font-size:clamp(30px,4vw,43px); font-weight:400; letter-spacing:-.8px; margin:0; }
    .text-link { border:1px solid var(--line); border-radius:99px; background:white; padding:9px 17px; color:#37322f; font-size:10px; text-decoration:none; white-space:nowrap; }
    .text-link:hover { border-color:#aaa; }

    /* --- CSS: HOME - EVENT CARDS ("Happening soon") --- */
    .event-grid { display:grid; grid-template-columns:repeat(3,1fr); gap:22px; }
    .event-card { min-width:0; border-radius:13px; padding:8px 8px 14px; box-shadow:var(--shadow); background:#fff; transition:transform .2s,box-shadow .2s; }
    .event-card:hover { transform:translateY(-4px); box-shadow:0 15px 34px rgba(31,24,20,.12); }
    .event-art { height:clamp(145px,19vw,245px); border-radius:10px; position:relative; overflow:hidden; }
    .event-art.stage { background:radial-gradient(ellipse at 50% 0%,rgba(255,145,65,.45),transparent 48%),repeating-linear-gradient(90deg,#351e35 0 4px,#713b45 7px,#d66a31 13px,#3d2444 19px); }
    .event-art.cup { background:repeating-linear-gradient(90deg,rgba(142,80,57,.15) 0 4px,rgba(255,224,202,.5) 8px 13px,rgba(255,244,227,.55) 17px 22px),linear-gradient(120deg,#d9a087,#f4c5a8); }
    .event-art.comedy { background:radial-gradient(ellipse at 45% 35%,#fa9acb 0,#e65ca7 55%,#c83c91 100%); }
    .category { position:absolute; top:12px; left:12px; border-radius:99px; padding:6px 10px; background:rgba(255,255,255,.92); color:#35302d; font-size:8px; font-weight:700; text-transform:uppercase; letter-spacing:.5px; }
    .event-info { padding:13px 8px 0; }
    .event-date { color:#9a938d; font-size:9px; text-transform:uppercase; letter-spacing:.6px; margin-bottom:7px; }
    .event-title { font-family:Gloock,Georgia,serif; font-size:20px; font-weight:400; margin-bottom:9px; }
    .event-bottom { display:flex; justify-content:space-between; align-items:center; gap:10px; }
    .price { color:var(--ink); font-size:17px; font-weight:800; letter-spacing:-.2px; } /* CHANGED by Moses: bolder prices */
    .ticket-btn { background:#111; color:#fff; border:0; border-radius:99px; padding:9px 14px; font-size:9px; font-weight:700; white-space:nowrap; }
    .ticket-btn:hover { background:var(--coral); }
    .empty-state { display:none; padding:34px; text-align:center; color:var(--muted); border:1px dashed var(--line); border-radius:12px; }

    /* --- CSS: HOME - "FOUR STEPS" SECTION --- */
    .steps { padding:30px 0 65px; }
    .steps h2 { margin-bottom:26px; }
    .step-grid { display:grid; grid-template-columns:repeat(4,1fr); border-top:1px solid #dcd8d4; padding-top:20px; gap:22px; }
    .step-num { color:#aaa39d; font-size:9px; letter-spacing:1px; margin-bottom:18px; }
    .step-title { font-family:Gloock,Georgia,serif; font-size:23px; margin-bottom:8px; }
    .step-copy { color:#85807b; font-size:10px; line-height:1.7; max-width:210px; }

    /* --- CSS: HOME - ORGANISER CALL TO ACTION --- */
    .organiser { border-top:1px solid #dedad6; padding:50px 0 70px; display:grid; grid-template-columns:.9fr 1.1fr; gap:45px; align-items:center; }
    .organiser h2 { font-size:clamp(38px,5vw,56px); line-height:1.03; margin-bottom:17px; }
    .organiser p { color:var(--muted); font-size:12px; line-height:1.7; max-width:330px; margin-bottom:20px; }

    /* ==============================================================
       CSS: FOR ORGANISERS (REWORKED by Moses) - two sections: .of (bento) and .of-how (steps + band)
       ============================================================== */
    .of { padding:70px 0 30px; border-top:1px solid #dedad6; }
    .of-grid { display:grid; grid-template-columns:1.05fr 1fr; gap:48px; align-items:center; }
    .of-head { text-align:left; }
    .of-tag { display:inline-block; background:var(--coral); color:#fff; font-size:10px; font-weight:800; letter-spacing:1.2px; text-transform:uppercase; padding:6px 14px; border-radius:99px; }
    .of-head h2 { font-size:clamp(38px,5.2vw,66px); line-height:1.02; margin:22px 0 16px; }
    .of-head h2 em { font-style:normal; color:var(--coral); }
    .of-head p { color:var(--muted); font-size:15px; line-height:1.7; max-width:520px; margin:0 0 28px; }
    .of-actions { display:flex; gap:12px; flex-wrap:wrap; }
    .of-actions .search-button, .of-actions .pill { padding:15px 28px; font-size:13px; }

    .mock { background:#fff; border-radius:26px; box-shadow:0 24px 60px rgba(31,24,20,.16); overflow:hidden; }
    .mock-top { display:flex; align-items:center; gap:7px; padding:14px 18px; background:#f3f1ee; }
    .mock-dot { width:10px; height:10px; border-radius:50%; background:#d6d1cc; }
    .mock-url { margin-left:10px; font-size:11px; font-weight:600; color:#8d8781; background:#fff; border-radius:99px; padding:5px 14px; }
    .mock-stage { display:grid; }
    .mock-slide { grid-area:1/1; opacity:0; transition:opacity 1s ease; display:flex; flex-direction:column; }
    .mock-slide.on { opacity:1; }
    .mock-slide .mock-hero { flex:1; }
    .mock-hero { min-height:230px; background:linear-gradient(135deg,#6b3a3a,#2a1a22) center/cover; display:flex; flex-direction:column; align-items:center; justify-content:center; gap:14px; text-align:center; padding:24px; color:#fff; }
    .mock-hero b { font:400 clamp(28px,3.4vw,42px)/1.05 Gloock, Georgia, serif; }
    .mock-pill { background:var(--coral); color:#fff; font-size:10px; font-weight:800; letter-spacing:1px; text-transform:uppercase; padding:5px 12px; border-radius:99px; }
    .mock-band { background:var(--coral); color:#fff; text-align:center; font-size:15px; font-weight:800; letter-spacing:.4px; padding:14px; text-transform:uppercase; }
    .mock-body { padding:6px 22px 10px; }
    .mock-row { display:flex; justify-content:space-between; align-items:center; gap:12px; padding:16px 0; border-bottom:1px solid #eeeae7; font-size:13px; font-weight:700; }
    .mock-row:last-child { border-bottom:0; }
    .mock-faces { display:flex; }
    .mock-faces i { width:32px; height:32px; border-radius:50%; background:#171615; color:#fff; font-style:normal; font-size:12px; font-weight:800; display:flex; align-items:center; justify-content:center; border:2px solid #fff; margin-left:-8px; }
    .mock-faces i:nth-child(2) { background:var(--coral); }
    .mock-faces i:nth-child(3) { background:#8d8781; }
    .mock-faces i:nth-child(4) { background:#f3f1ee; color:#171615; }
    .mock-tix { display:flex; gap:8px; }
    .mock-tix em { font-style:normal; background:#f3f1ee; border-radius:99px; padding:8px 14px; font-size:12px; font-weight:600; }
    .mock-tix b { color:var(--coral); margin-left:4px; }
    .of-how { padding:60px 0 80px; }
    .of-how-head { margin-bottom:26px; }
    .of-how h2 { font-size:clamp(34px,4.6vw,56px); line-height:1.04; }
    .of-how h2 span { color:#9a948e; }
    .of-steps { display:grid; grid-template-columns:repeat(4,1fr); gap:16px; margin-bottom:46px; }
    .of-card { position:relative; border-radius:28px; padding:26px 24px 24px; min-height:380px; display:flex; flex-direction:column; justify-content:space-between; background:#fff; color:#171615; box-shadow:0 10px 28px rgba(31,24,20,.08), inset 0 0 0 2px transparent; transition:box-shadow .2s; }
    .of-card:hover { box-shadow:0 10px 28px rgba(31,24,20,.08), inset 0 0 0 2px #171615; }
    .of-n { font:400 64px/1 Gloock, Georgia, serif; letter-spacing:-2px; opacity:.9; }
    .of-card h3 { font:800 25px/1.12 Inter, Arial, sans-serif; letter-spacing:-.6px; margin:0 0 12px; }
    .of-card p { font-size:14.5px; font-weight:500; line-height:1.6; margin:0; opacity:.82; }
    .of-ico { width:56px; height:56px; border-radius:50%; background:#171615; display:flex; align-items:center; justify-content:center; }
    .of-ico svg { width:26px; height:26px; fill:none; stroke:#fff; stroke-width:2.2; stroke-linecap:round; stroke-linejoin:round; }
    .of-band { display:grid; grid-template-columns:1fr 1.15fr; gap:30px; align-items:center; background:var(--coral); color:#fff; border-radius:28px; padding:clamp(28px,5vw,56px); }
    .of-band h2 { font-size:clamp(30px,4vw,48px); line-height:1.05; margin-bottom:12px; }
    .of-band p { opacity:.9; font-size:14px; margin:0 0 22px; }
    .of-band .search-button { background:#171615; padding:15px 30px; font-size:13px; }
    .of-band .search-button:hover { background:#000; }
    .of-stats { display:grid; grid-template-columns:repeat(3,1fr); gap:20px; text-align:left; }
    .of-stats strong { display:block; font:800 clamp(30px,4vw,48px)/1 Inter, Arial, sans-serif; letter-spacing:-1.5px; }
    .of-stats span { display:block; margin-top:8px; font-size:12px; font-weight:600; opacity:.88; }
    @media (max-width:900px) {
      .of-grid { grid-template-columns:1fr; gap:32px; }
      .of-band { grid-template-columns:1fr; }
      .of-steps { grid-template-columns:repeat(2,1fr); }
    }
    @media (max-width:560px) { .of-steps { grid-template-columns:1fr; } .of-card { min-height:300px; } }
    .orange-btn { border:0; border-radius:2px; background:var(--orange); color:white; padding:12px 18px; font-size:10px; font-weight:700; }
    .orange-btn:hover { background:#df5723; }
    .organiser-art { height:clamp(220px,30vw,350px); border-radius:0; }

    /* --- CSS: FOOTER --- */
    footer { border-top:1px solid #eeeae7; padding:35px 0 18px; }
    .footer-grid { display:grid; grid-template-columns:1.5fr repeat(3,1fr); gap:35px; padding-bottom:35px; }
    .footer-brand p { color:#8d8781; font-size:10px; line-height:1.7; max-width:190px; margin-top:15px; }
    .footer-col h4 { color:#aaa39d; font-size:9px; letter-spacing:1px; text-transform:uppercase; margin:3px 0 14px; }
    .footer-col a { display:block; color:#4d4844; text-decoration:none; font-size:10px; margin:0 0 10px; }
    .footer-col a:hover { color:var(--coral); }
    .copyright { border-top:1px solid #eeeae7; padding-top:16px; display:flex; justify-content:space-between; color:#a39d97; font-size:9px; }

    /* --- CSS: MODAL / QUANTITY / NOTICE STYLES — Not used by the current markup (left over for future pop-ups) --- */
    .modal-backdrop { display:none; position:fixed; inset:0; background:rgba(18,15,13,.45); z-index:20; align-items:center; justify-content:center; padding:20px; }
    .modal-backdrop.open { display:flex; }
    .modal { width:min(440px,100%); background:white; border-radius:16px; padding:28px; box-shadow:0 24px 80px rgba(0,0,0,.2); position:relative; }
    .modal-close { position:absolute; top:13px; right:15px; border:0; background:none; font-size:23px; color:#777; }
    .modal h3 { font:400 29px Gloock,Georgia,serif; margin:0 28px 8px 0; }
    .modal p { color:var(--muted); font-size:11px; line-height:1.6; margin-bottom:20px; }
    .modal label { display:block; font-size:10px; font-weight:600; margin:13px 0 6px; }
    .modal input,.modal select { width:100%; border:1px solid var(--line); border-radius:7px; padding:11px; font-size:12px; outline:none; }
    .modal input:focus,.modal select:focus { border-color:#888; }
    .modal .submit { width:100%; margin-top:18px; border:0; border-radius:99px; background:#111; color:white; padding:13px; font-size:11px; font-weight:700; }
    .modal .submit:hover { background:var(--coral); }
    .modal-note { font-size:9px!important; margin:12px 0 0!important; color:#9a938d!important; }
    .qty-row { display:flex; justify-content:space-between; align-items:center; margin:15px 0; font-size:11px; }
    .qty-control { display:flex; align-items:center; gap:13px; }
    .qty-control button { width:27px; height:27px; border:1px solid var(--line); background:#fff; border-radius:50%; }
    .notice { display:none; padding:10px 12px; margin-top:12px; background:#f4f2ef; border-radius:7px; color:#57514c; font-size:10px; line-height:1.5; }
    .notice.show { display:block; }

    /* --- CSS: RESPONSIVE (home page) - tablet / phone --- */
    @media(max-width:760px) {
      .wrap { width:min(100% - 36px,600px); }
      .topbar { height:62px; }
      nav { display:none; position:absolute; top:62px; left:0; right:0; z-index:5; padding:18px 24px; background:#fff; box-shadow:var(--shadow); flex-direction:column; gap:18px; }
      nav.open { display:flex; }
      .menu-toggle { display:block; }
      .nav-actions .pill { padding:8px 11px; font-size:9px; }
      .hero { padding:45px 0 35px; }
      h1 { letter-spacing:-1.5px; }
      .searchbar { border-radius:18px; grid-template-columns:1fr 1fr; padding:10px; }
      .search-field { padding:9px 10px; }
      .search-field:nth-child(2) { border-right:0; }
      .search-field:nth-child(3) { border-top:1px solid #e8e5e3; }
      .search-button { width:100%; }
      .event-grid { gap:12px; }
      .event-art { height:150px; }
      .event-title { font-size:17px; }
      .ticket-btn { padding:8px 10px; }
      .organiser { grid-template-columns:1fr; gap:24px; }
      .organiser-art { grid-row:1; height:230px; }
      .footer-grid { grid-template-columns:repeat(2,1fr); }
    }

    /* --- CSS: RESPONSIVE (home page) - small phones --- */
    @media(max-width:500px) {
      .nav-actions { gap:6px; }
      .nav-actions .pill { padding:8px 9px; }
      .hero { padding-top:34px; }
      h1 { font-size:43px; }
      .hero-copy { font-size:11px; }
      .searchbar { grid-template-columns:1fr 1fr; }
      .search-field:first-child { grid-column:1/-1; border-right:0; border-bottom:1px solid #e8e5e3; }
      .event-grid { grid-template-columns:1fr; }
      .event-card { display:grid; grid-template-columns:42% 1fr; gap:7px; align-items:center; }
      .event-art { height:145px; }
      .event-info { padding:8px; }
      .event-title { font-size:20px; }
      .step-grid { grid-template-columns:repeat(2,1fr); row-gap:25px; }
      .steps { padding-bottom:45px; }
      .section { padding:42px 0; }
      .footer-grid { gap:25px 15px; }
      .copyright { gap:10px; flex-wrap:wrap; }
    }

    /* --- CSS: UTILITY - elements with the hidden attribute are always hidden --- */
    [hidden] { display:none !important; }

/* ==============================================================
   CSS: ACCOUNT AREA
   Guest buttons, profile avatar button and dropdown menu
   ============================================================== */
#guestActions { display:flex; align-items:center; gap:10px; }
.profile-menu { position:relative; }
.profile-btn {
  width:38px; height:38px; border-radius:50%; border:1px solid var(--ink);
  background:#fff; color:var(--ink); font-size:14px; font-weight:600;
  display:grid; place-items:center; padding:0; overflow:hidden;
}
.profile-btn img { width:100%; height:100%; object-fit:cover; }
.profile-btn:hover { border-color:var(--coral); }
.profile-btn:focus-visible { outline:2px solid var(--ink); outline-offset:2px; }
.profile-dropdown {
  position:absolute; right:0; top:46px; min-width:160px; z-index:15;
  background:#fff; border:1px solid var(--line); border-radius:12px;
  box-shadow:var(--shadow); padding:6px;
}
.profile-dropdown a, .profile-dropdown button {
  display:block; width:100%; text-align:left; border:0; background:none;
  padding:10px 12px; border-radius:8px; font-size:12px; color:var(--ink); text-decoration:none;
}
.profile-dropdown a:hover, .profile-dropdown button:hover { background:var(--soft); color:var(--coral); }

    /* ==============================================================
       CSS: CUSTOMER TICKETING FLOW
       Styles for the Browse, Details, Seats, Checkout, Confirmation and My Tickets views
       ============================================================== */
    .workflow-page { padding:42px 0 70px; }
    .workflow-page[hidden] { display:none !important; }
    .workflow-page .page-top { margin-bottom:28px; }
    .workflow-page .page-top h1 { font-size:clamp(38px,5vw,58px); margin:16px 0 10px; }
    .workflow-page .page-top p { color:var(--muted); font-size:12px; line-height:1.7; }
    .workflow-back { border:0; background:none; color:#716b66; padding:0; margin:0 0 25px; font-size:11px; }
    .workflow-back:hover { color:var(--coral); }

    /* --- CSS: BROWSE VIEW - filter bar --- */
    .filter-panel { display:grid; grid-template-columns:1.2fr 1fr 1fr 1fr auto; gap:12px; align-items:end; padding:16px; border-radius:14px; background:var(--soft); margin-bottom:24px; }
    .filter-panel label,.checkout-form label { display:flex; flex-direction:column; gap:7px; color:#77716c; font-size:10px; }
    .filter-panel input,.filter-panel select,.checkout-form input { width:100%; border:1px solid var(--line); border-radius:8px; background:white; padding:12px; color:var(--ink); font-size:11px; outline:none; }
    .filter-panel input:focus,.filter-panel select:focus,.checkout-form input:focus { border-color:var(--coral); }
    .workflow-count { display:flex; justify-content:space-between; color:#8a837d; font-size:10px; margin:0 0 15px; }

    /* --- CSS: BROWSE VIEW - results grid and cards --- */
    .workflow-grid { display:grid; grid-template-columns:repeat(3,minmax(0,1fr)); gap:20px; }
    .workflow-card { border:1px solid #f0edeb; border-radius:13px; padding:8px 8px 15px; background:#fff; box-shadow:var(--shadow); }
    .workflow-card .event-art { height:190px; }
    .workflow-card .event-info { padding:13px 8px 0; }
    .workflow-card .event-title { font-size:21px; }
    .workflow-card .event-bottom { margin-top:12px; }

    /* --- CSS: DETAILS VIEW --- */
    .details-layout,.seat-layout,.checkout-layout { display:grid; grid-template-columns:minmax(0,1.4fr) minmax(260px,.8fr); gap:28px; align-items:start; }
    .details-art { min-height:300px; border-radius:14px; margin-bottom:24px; }
    .details-copy { color:var(--muted); font-size:12px; line-height:1.8; }
    .details-meta { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:12px; margin:22px 0; }
    .meta-box { border:1px solid var(--line); border-radius:10px; padding:14px; }
    .meta-box small { display:block; color:#99918b; font-size:9px; text-transform:uppercase; letter-spacing:.7px; margin-bottom:7px; }
    .meta-box strong { font-size:12px; font-weight:600; }
    .panel-card { border:1px solid var(--line); border-radius:13px; padding:22px; background:white; box-shadow:var(--shadow); }
    .panel-card h3 { font:400 25px Gloock,Georgia,serif; margin:0 0 14px; }
    .panel-card p { color:var(--muted); font-size:11px; line-height:1.7; }
    .panel-price { font:400 28px Gloock,Georgia,serif; margin:15px 0; }
    .full-button { width:100%; }

    /* --- CSS: SEATS VIEW - stage bar, seat map, legend --- */
    .seat-stage { width:75%; margin:0 auto 26px; padding:12px; text-align:center; border-radius:5px 5px 18px 18px; background:#f4e7df; color:#81756d; font-size:9px; font-weight:700; letter-spacing:2px; }
    .seat-map { display:grid; grid-template-columns:repeat(8,minmax(25px,1fr)); gap:9px; padding:20px 10px; }
    .seat { border:0; border-radius:6px 6px 3px 3px; min-height:32px; background:#e7e2dd; color:#514b46; font-size:9px; }
    .seat:hover:not(:disabled) { outline:2px solid #c9b5a8; }
    .seat.selected { background:var(--coral); color:white; }
    .seat.occupied { background:#292624; color:white; opacity:.35; cursor:not-allowed; }
    .seat-legend { display:flex; justify-content:center; gap:18px; flex-wrap:wrap; color:#817a74; font-size:9px; }
    .seat-legend span { display:flex; align-items:center; gap:6px; }
    .seat-dot { width:10px; height:10px; display:inline-block; border-radius:3px; background:#e7e2dd; }
    .seat-dot.selected { background:var(--coral); }
    .seat-dot.occupied { background:#292624; opacity:.45; }
    .selected-list { color:#77716c; font-size:11px; line-height:1.9; min-height:35px; }

    /* --- CSS: ORDER SUMMARY (checkout and confirmation) --- */
    .order-line { display:flex; justify-content:space-between; gap:12px; padding:12px 0; border-bottom:1px solid var(--line); color:#77716c; font-size:11px; }
    .order-total { display:flex; justify-content:space-between; align-items:center; padding:17px 0; margin-top:4px; border-top:1px solid var(--line); font-size:12px; }
    .order-total strong { font:400 24px Gloock,Georgia,serif; }

    /* --- CSS: CHECKOUT FORM --- */
    .checkout-form { display:grid; gap:17px; border:1px solid var(--line); border-radius:13px; padding:24px; box-shadow:var(--shadow); }
    .checkout-form h2 { font-size:29px; margin:0 0 5px; }
    .checkout-form .form-row { display:grid; grid-template-columns:1fr 1fr; gap:14px; }
    .checkout-form .check-row { display:flex; flex-direction:row; align-items:center; gap:9px; }
    .checkout-form .check-row input { width:auto; }
    .fine-print { color:#9a938d; font-size:9px; line-height:1.6; margin:0; }

    /* --- CSS: CONFIRMATION VIEW --- */
    .confirmation-card { max-width:650px; margin:10px auto 0; text-align:center; border:1px solid var(--line); border-radius:16px; padding:38px; box-shadow:var(--shadow); }
    .success-mark { width:48px; height:48px; margin:0 auto 18px; display:grid; place-items:center; border-radius:50%; background:#edf5ed; color:#477b4d; font-size:24px; }
    .confirmation-card h1 { font-size:clamp(40px,5vw,58px); }
    .confirmation-card > p:not(.eyebrow) { color:var(--muted); font-size:12px; line-height:1.7; }
    .confirmation-summary { text-align:left; margin:24px 0; padding:18px; border-radius:10px; background:var(--soft); }

    /* --- CSS: MY TICKETS VIEW --- */
    .ticket-list { display:grid; gap:15px; }
    .ticket-item { display:grid; grid-template-columns:150px 1fr auto; gap:18px; align-items:center; border:1px solid var(--line); border-radius:13px; padding:10px; box-shadow:var(--shadow); }
    .ticket-item .event-art { height:115px; }
    .ticket-item h3 { font:400 22px Gloock,Georgia,serif; margin:7px 0; }
    .ticket-item p { color:#8a837d; font-size:10px; margin:4px 0; }
    .ticket-code { color:#77716c; font-size:9px; text-align:right; }
    .empty-tickets { border:1px dashed var(--line); border-radius:12px; padding:35px; text-align:center; color:var(--muted); font-size:12px; }
    .inline-action { border:0; background:none; padding:0; color:var(--coral); font-size:11px; text-decoration:underline; }

    /* --- CSS: RESPONSIVE (ticketing views) - tablet / phone --- */
    @media(max-width:760px) {
      .filter-panel { grid-template-columns:1fr 1fr; }
      .workflow-grid { grid-template-columns:repeat(2,minmax(0,1fr)); gap:12px; }
      .workflow-card .event-art { height:150px; }
      .details-layout,.seat-layout,.checkout-layout { grid-template-columns:1fr; }
      .ticket-item { grid-template-columns:100px 1fr; }
      .ticket-code { grid-column:2; text-align:left; }
    }

    /* --- CSS: RESPONSIVE (ticketing views) - small phones --- */
    @media(max-width:500px) {
      .workflow-grid { grid-template-columns:1fr; }
      .workflow-card { display:grid; grid-template-columns:40% 1fr; gap:8px; align-items:center; }
      .workflow-card .event-art { height:145px; }
      .workflow-card .event-info { padding:7px; }
      .filter-panel { grid-template-columns:1fr; }
      .details-meta { grid-template-columns:1fr 1fr; }
      .seat-map { gap:5px; padding:15px 0; }
      .seat { min-height:29px; font-size:8px; }
      .checkout-form .form-row { grid-template-columns:1fr; }
      .confirmation-card { padding:25px 17px; }
    }

  
    /* ==============================================================
       CHANGED by Moses: READABILITY PASS (toned down). Slightly larger
       text and a wider page, same coral + Gloock/Inter look.
       ============================================================== */
    .wrap { width:min(1320px, calc(100% - 64px)); }
    .brand { font-size:24px; }
    nav a { font-size:15px; font-weight:600; }
    .pill { font-size:12px; font-weight:700; padding:11px 22px; }
    .eyebrow { font-size:11px; font-weight:700; padding:9px 17px; }
    h1 { font-size:clamp(44px,6.6vw,84px); }
    .hero-copy { font-size:16px; font-weight:500; max-width:660px; line-height:1.65; }
    .searchbar { width:min(900px,100%); }
    .search-field label { font-size:10px; font-weight:700; }
    .search-field input,.search-field select { font-size:13px; font-weight:500; }
    .search-button { font-size:12px; font-weight:700; padding:15px 30px; }
    .kicker { font-size:11px; font-weight:700; }
    .text-link { font-size:12px; font-weight:700; padding:10px 19px; }
    .category { font-size:10px; font-weight:700; }
    .event-date { font-size:11px; font-weight:700; }
    .event-title { font-size:22px; }
    .price { font-size:18px; }
    .ticket-btn { font-size:11px; font-weight:700; padding:10px 17px; }
    .footer-brand p { font-size:12px; max-width:230px; }
    .footer-col h4 { font-size:11px; font-weight:700; }
    .footer-col a { font-size:12px; font-weight:500; }
    .copyright { font-size:11px; }
    .organiser p { font-size:13px; }
    .of-head p { font-size:16px; }
    .modal p { font-size:12px; } .modal label { font-size:11px; } .modal input,.modal select { font-size:13px; }
    .modal .submit { font-size:12px; } .modal-note { font-size:10px!important; } .notice { font-size:11px; }
    .workflow-page .page-top p { font-size:13px; } .workflow-back { font-size:12px; }
    .filter-panel label,.checkout-form label { font-size:11px; }
    .filter-panel input,.filter-panel select,.checkout-form input { font-size:12px; }
    .workflow-count { font-size:11px; } .details-copy { font-size:13px; }
    .meta-box small { font-size:10px; } .meta-box strong { font-size:13px; }
    .panel-card p,.selected-list,.order-line { font-size:12px; } .order-total { font-size:13px; }
    .seat-stage,.seat,.seat-legend,.fine-print { font-size:10px; }
    @media (max-width:640px){ .nav-actions .pill{font-size:11px;padding:8px 12px;} }

    /* ADDED by Moses: reviews band (clean white, slow rolling cards) */
    .reviews { background:#fff; padding:70px 0 80px; text-align:center; overflow:hidden; }
    .reviews h2 { margin-bottom:20px; }
    .rv-icons { display:flex; justify-content:center; gap:14px; margin-bottom:40px; }
    .rv-icons svg { width:28px; height:28px; }
    .rv-window { overflow:hidden; -webkit-mask-image:linear-gradient(90deg,transparent 0,#000 14%,#000 86%,transparent 100%); mask-image:linear-gradient(90deg,transparent 0,#000 14%,#000 86%,transparent 100%); }
    .rv-track { display:flex; gap:20px; width:max-content; padding:10px 0 20px; animation:rvRoll 60s linear infinite; }
    .rv-window:hover .rv-track { animation-play-state:paused; }
    @keyframes rvRoll { from { transform:translateX(0); } to { transform:translateX(calc(-50% - 10px)); } }
    .rv-card { margin:0; width:340px; flex:none; text-align:left; background:#fff; border:1px solid #ece8e4; border-radius:22px; padding:22px; box-shadow:0 12px 30px rgba(23,22,21,.06); }
    .rv-top { display:flex; align-items:center; gap:12px; margin-bottom:14px; }
    .rv-av { width:48px; height:48px; border-radius:50%; object-fit:cover; flex:none; background:#eee; }
    .rv-top b { display:block; font-size:14px; font-weight:800; }
    .rv-top small { color:#8d8781; font-size:12px; }
    .rv-pl { margin-left:auto; width:34px; height:34px; border-radius:50%; background:#f3f1ee; display:flex; align-items:center; justify-content:center; }
    .rv-pl svg { width:17px; height:17px; }
    .rv-card blockquote { margin:0; font-size:14.5px; line-height:1.6; font-weight:500; color:#2b2826; }
    /* brand colours for the platform logos */
    .ic-x { fill:#000; } .ic-whatsapp { fill:#25D366; } .ic-facebook { fill:#1877F2; }
    .ic-instagram { fill:url(#igGrad); }
    .ic-tiktok { fill:#000; filter:drop-shadow(1.2px 1.2px 0 #fe2c55) drop-shadow(-1.2px -1.2px 0 #25f4ee); }
    @media (prefers-reduced-motion:reduce){ .rv-track{animation:none;} }
    @media (max-width:640px){ .rv-card{width:280px;} }

    /* ADDED by Moses: full-width video carousel (3 concert videos, text changes with each) */
    .watch { position:relative; width:100%; aspect-ratio:21/9; min-height:420px; max-height:86vh; background:#000 center / cover no-repeat; overflow:hidden; margin:10px 0 60px; }
    .watch-frame { position:absolute; inset:0; pointer-events:none; }
    .watch-frame iframe { position:absolute; top:50%; left:50%; width:max(100%,177.78vh); height:max(100%,56.25vw); transform:translate(-50%,-50%); border:0; opacity:0; transition:opacity .6s; }
    .watch.started .watch-frame iframe { opacity:1; }
    .watch-shade { position:absolute; inset:0; background:linear-gradient(270deg,rgba(0,0,0,.85) 0%,rgba(0,0,0,.55) 38%,rgba(0,0,0,0) 72%); pointer-events:none; }
    .watch-text { position:absolute; top:50%; right:max(32px,6vw); transform:translateY(-50%); width:min(470px,86%); color:#fff; text-align:left; transition:opacity .35s,transform .35s; }
    .watch-text.swap { opacity:0; transform:translateY(-46%); }
    .watch-text .kicker { color:#ffd9dc; }
    .watch-text h2 { color:#fff; font-size:clamp(34px,4.6vw,60px); line-height:1.04; margin-bottom:14px; }
    .watch-text p { font-size:16px; line-height:1.6; font-weight:500; opacity:.92; margin:0 0 22px; }
    .watch-text .search-button { display:inline-block; text-decoration:none; }
    .watch-ctrl { position:absolute; left:50%; bottom:26px; transform:translate(-50%,10px); display:flex; align-items:center; gap:10px; padding:8px 12px; border-radius:99px; background:rgba(0,0,0,.55); backdrop-filter:blur(6px); opacity:0; pointer-events:none; transition:opacity .25s,transform .25s; z-index:3; }
    .watch:hover .watch-ctrl, .watch.show-ctrl .watch-ctrl, .watch:focus-within .watch-ctrl { opacity:1; pointer-events:auto; transform:translate(-50%,0); }
    .watch-ctrl button { border:0; background:rgba(255,255,255,.14); color:#fff; width:42px; height:42px; border-radius:50%; display:flex; align-items:center; justify-content:center; cursor:pointer; transition:background .2s,transform .2s; }
    .watch-ctrl button:hover { background:rgba(255,255,255,.3); }
    .watch-ctrl button svg { width:20px; height:20px; fill:#fff; }
    .watch-ctrl .big { width:56px; height:56px; background:var(--coral); }
    .watch-ctrl .big:hover { background:#dc505a; transform:scale(1.06); }
    .watch-ctrl .big svg { width:26px; height:26px; }
    .watch-ctrl .txt { width:auto; border-radius:99px; padding:0 16px; font-size:12px; font-weight:800; }
    .watch .i-pause { display:none; } .watch.is-playing .i-pause { display:block; } .watch.is-playing .i-play { display:none; }
    .watch-dots { position:absolute; left:max(32px,6vw); bottom:30px; display:flex; gap:8px; z-index:2; }
    .watch-dots i { width:34px; height:4px; border-radius:4px; background:rgba(255,255,255,.35); overflow:hidden; position:relative; }
    .watch-dots i.on::after { content:""; position:absolute; inset:0; background:#fff; transform-origin:left; animation:watchFill var(--dur,14s) linear forwards; }
    .watch.paused .watch-dots i.on::after { animation-play-state:paused; }
    @keyframes watchFill { from { transform:scaleX(0); } to { transform:scaleX(1); } }
    @media (max-width:900px){ .watch { aspect-ratio:16/10; } }
    @media (max-width:700px){ .watch { aspect-ratio:auto; height:82vh; min-height:480px; } .watch-text { top:auto; bottom:112px; transform:none; right:20px; left:20px; width:auto; } .watch-text.swap { transform:translateY(12px); } .watch-text p { font-size:15px; } .watch-shade { background:linear-gradient(0deg,rgba(0,0,0,.88) 0%,rgba(0,0,0,.35) 60%,rgba(0,0,0,.1) 100%); } .watch-ctrl { bottom:18px; padding:6px 10px; gap:8px; } .watch-ctrl button { width:38px; height:38px; } .watch-ctrl .big { width:50px; height:50px; } .watch-dots { left:20px; bottom:auto; top:18px; } }

    /* ADDED by Moses: Create Account / Sign in live inside the hamburger menu on small screens */
    .nav-auth { display:none; }
    @media (max-width:760px){
      #guestActions { display:none; }
      .nav-auth { display:flex; flex-direction:column; gap:10px; width:100%; padding-top:6px; border-top:1px solid #eeeae7; }
      .nav-auth .pill { text-align:center; font-size:15px; padding:14px 20px; }
      nav { max-height:calc(100vh - 62px); overflow:auto; }
      .hero-copy { font-size:15px !important; }
      .topbar { justify-content:flex-start; } .topbar .brand { margin-right:auto; }
    }
    @media (max-width:760px){ .searchbar .search-button { grid-column:1/-1; width:100%; } }
    @media (max-width:420px){ .event-info { min-width:0; } .event-bottom { flex-wrap:wrap; gap:10px; } .price { font-size:17px; } .ticket-btn { padding:10px 15px; } .event-title { font-size:21px; } }
    @media (max-width:500px){ .searchbar .search-button { padding:15px; } .watch-text h2 { font-size:34px; } }
</style>
<link rel="icon" type="image/svg+xml" href="../Images/brand/logo-mark.svg">
</head>
<body>

  <!-- ==============================================================
       HTML: HEADER
       Logo, main navigation and account area
       ============================================================== -->
  <header class="wrap topbar">
    <a class="brand" href="eventhub_landing.php" aria-label="EventHub home"><img src="../Images/brand/logo-full.svg" alt="EventHub" style="height:30px;width:auto;display:block"></a>
    <button class="menu-toggle" id="menuToggle" aria-label="Toggle navigation" aria-expanded="false">☰</button>

    <!-- --- HTML: main navigation (CHANGED by Moses) ---
         Guests see links about the platform, in the same order as the sections of this page:
         Events (Happening soon) -> How it works (four steps) -> For organisers.
         Signed-in customers see Events and My tickets, organisers see Events and My events. -->
    <nav id="mainNav" aria-label="Main navigation">
<?php if (!$user): ?>
      <a href="#events" data-scroll="events">Events</a>
      <a href="#how" data-scroll="how">How to book</a>
      <a href="#becomeOrganiser" data-scroll="becomeOrganiser">For organisers</a>
      <!-- ADDED by Moses: on small screens the Create Account / Sign in buttons move into this menu (hidden on desktop) -->
      <div class="nav-auth">
        <a class="pill dark" href="eventhub_signup.php">Create Account</a>
        <a class="pill" href="eventhub_signIn.php">Sign in</a>
      </div>
<?php else: ?>
      <a href="#events" data-scroll="events">Events</a>
<?php   if (($user['Role'] ?? '') === 'Customer'): ?>
      <a href="#how" data-scroll="how">How to book</a>
      <a href="<?= htmlspecialchars($ticketsUrl) ?>">My tickets</a>
<?php   elseif (($user['Role'] ?? '') === 'Organizer'): ?>
      <a href="../Organiser/controller_organiser.php?cmd=MyEvents">My events</a>
<?php   elseif (($user['Role'] ?? '') === 'Admin'): ?>
      <a href="../Admin/controller_admin.php?cmd=Overview">Admin</a>
<?php   endif; ?>
<?php endif; ?>
    </nav>

    <!-- --- HTML: account area - guests see Create Account / Sign in; signed-in users see an avatar menu --- -->
    <div class="nav-actions">

<?php /* --- PHP: GUEST view --- */ ?>
<?php if (!$user): ?>
  <div id="guestActions">
    <a class="pill dark" id="SignUpBtn" href="eventhub_signup.php">Create Account</a>
    <a class="pill" id="LoginBtn" href="eventhub_signIn.php">Sign in</a>
  </div>

<?php /* --- PHP: SIGNED-IN view (avatar, dropdown with My profile and Sign out) --- */ ?>
<?php else: ?>
  <div class="profile-menu" id="profileMenu">
    <button class="profile-btn" id="profileBtn" aria-label="Account menu" aria-haspopup="true" aria-expanded="false">
      <?php if (!empty($user['ProfileImg'])): ?>
        <img src="<?= e($user['ProfileImg']) ?>" alt="">
      <?php else: ?>
        <span id="profileInitial"><?= e($initial) ?></span>
      <?php endif; ?>
    </button>
    <div class="profile-dropdown" id="profileDropdown" hidden>
      <a href="eventhub_profile.php">My profile</a>

      <?php /* --- PHP: sign-out is a POST form so it can carry a CSRF token --- */ ?>
      <form method="post" action="logout.php">
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
        <button type="submit" id="signOutBtn">Sign out</button>
      </form>
    </div>
  </div>
<?php endif; ?>
</div>
  </header>

  <!-- ==============================================================
       HTML: MAIN CONTENT
       Home sections first, then the hidden customer views that JavaScript swaps in
       ============================================================== -->
  <main>

    <!-- ==============================================================
         HOME: HERO + SEARCH
         Search sends the visitor to the Browse view with their filters applied
         ============================================================== -->
    <section class="wrap hero">
      <?php /* ADDED by Moses: .hero-top groups the heading + search bar so the faint New York skyline can sit behind them (full page width, hero only) */ ?>
      <div class="hero-top">
      <span class="eyebrow">Your city, your next experience</span>
      <h1>Find your next night out</h1>
      <p class="hero-copy">Concerts, sport, theatre and conferences. One place to browse, book and keep your tickets.</p>

      <form class="searchbar" id="eventSearch">
        <div class="search-field">
          <label for="keyword">Find</label>
          <input id="keyword" type="search" placeholder="Key word" aria-label="Search events by keyword">
        </div>
        <div class="search-field">
          <label for="location">Location</label>
          <input id="location" type="text" value="" placeholder="Any city" aria-label="Event location">
        </div>
        <div class="search-field">
          <label for="when">When</label>
          <select id="when" aria-label="When">
            <option value="any">Any time</option>
            <option value="week">This week</option>
            <option value="weekend">This weekend</option>
            <option value="month">This month</option>
          </select>
        </div>
        <button class="search-button" type="submit">Search</button>
      </form>
      </div><!-- /.hero-top -->
      <!-- ADDED by Moses: carousel of live events (shown to everyone, guests included). Falls back to the striped art when there are no events. -->
      <div class="hero-banner" id="banner">
<?php if (!$bannerEvents): ?>
        <div class="stripe-art" style="position:absolute;inset:0;border-radius:0" role="img" aria-label="Peach and cream vertical striped artwork"></div>
<?php endif; ?>
<?php foreach ($bannerEvents as $i => $ev): ?>
        <a class="banner-slide<?= $i === 0 ? ' on' : '' ?>" href="../Public/controller_public.php?cmd=Event&id=<?= urlencode($ev['id']) ?>">
          <div class="banner-art <?= $ev['art'] ?>"<?= $ev['cover'] ? ' style="background:url(\'' . htmlspecialchars($ev['cover']) . '\') center / cover no-repeat"' : '' ?>></div>
          <div class="banner-caption"><small><?= htmlspecialchars($ev['category']) ?> &middot; <?= htmlspecialchars($ev['date']) ?></small><strong><?= htmlspecialchars($ev['name']) ?></strong></div>
        </a>
<?php endforeach; ?>
<?php if (count($bannerEvents) > 1): ?>
        <div class="banner-dots"><?php foreach ($bannerEvents as $i => $ev): ?><span class="<?= $i === 0 ? 'on' : '' ?>"></span><?php endforeach; ?></div>
<?php endif; ?>
      </div>
    </section>

    <!-- ==============================================================
         HOME: HAPPENING SOON
         Static event cards; data-category / data-search power the live filter on this page
         ============================================================== -->
    <section class="section" id="events">
      <div class="wrap">
        <div class="section-head">
          <div><div class="kicker">The good stuff</div><h2>Happening soon</h2></div>
          <a class="text-link" href="#events" id="viewAll">View all&nbsp; ↗</a>
        </div>
        <div class="event-grid" id="eventGrid">
<?php /* CHANGED by Moses: one card per live event from the database (was 3 typed-in cards) */ ?>
<?php foreach ($homeEvents as $ev): ?>
          <article class="event-card" data-category="<?= htmlspecialchars($ev['category']) ?>" data-search="<?= htmlspecialchars(strtolower($ev['name'] . ' ' . $ev['category'] . ' ' . $ev['venue'])) ?>">
            <div class="event-art <?= $ev['art'] ?>"<?= $ev['cover'] ? ' style="background:url(\'' . htmlspecialchars($ev['cover']) . '\') center / cover no-repeat"' : '' ?>><span class="category"><?= htmlspecialchars($ev['category']) ?></span></div>
            <div class="event-info">
              <div class="event-date"><?= htmlspecialchars($ev['date']) ?></div>
              <h3 class="event-title"><?= htmlspecialchars($ev['name']) ?></h3>
              <div class="event-bottom"><span class="price"><?= $ev['left'] <= 0 ? 'Sold out' : ($ev['price'] == 0 ? 'Free' : 'From $' . number_format($ev['price'], 2)) ?></span><button class="ticket-btn" data-event-id="<?= htmlspecialchars($ev['id']) ?>">Get tickets</button></div>
            </div>
          </article>
<?php endforeach; ?>
        </div>
        <div class="empty-state" id="emptyState"><?= $homeEvents ? "No events match those filters. Try another keyword or category." : "No events are on sale yet. Check back soon." ?></div>
      </div>
    </section>

    <!-- ==============================================================
         HOME: FOUR STEPS
         ============================================================== -->
    <section class="wrap steps" id="how">
      <!-- CHANGED by Moses: same card design as "How selling works" -->
      <div class="kicker">Easy as it should be</div>
      <h2>Book your next big night<br>in four easy steps</h2>
      <div class="of-steps" style="margin-top:28px">
        <article class="of-card"><span class="of-n">01</span><div><h3>Find</h3><p>Browse events by city, date or type and spot the night you want.</p></div><span class="of-ico"><svg viewBox="0 0 24 24"><circle cx="11" cy="11" r="6"/><path d="M20 20l-4.5-4.5"/></svg></span></article>
        <article class="of-card"><span class="of-n">02</span><div><h3>Choose</h3><p>Pick your ticket type and your seats in a few taps.</p></div><span class="of-ico"><svg viewBox="0 0 24 24"><path d="M3 9a2 2 0 0 0 0 6v3h18v-3a2 2 0 0 1 0-6V6H3z"/></svg></span></article>
        <article class="of-card"><span class="of-n">03</span><div><h3>Pay</h3><p>One quick checkout. Your order is saved for you.</p></div><span class="of-ico"><svg viewBox="0 0 24 24"><rect x="3" y="6" width="18" height="12" rx="2"/><path d="M3 10h18"/></svg></span></article>
        <article class="of-card"><span class="of-n">04</span><div><h3>Go</h3><p>Your tickets wait in My tickets, ready for the door.</p></div><span class="of-ico"><svg viewBox="0 0 24 24"><path d="M5 12l5 5 9-10"/></svg></span></article>
      </div>
    </section>

    <!-- ==============================================================
         ADDED by Moses: FULL-WIDTH VIDEO (customers)
         Sits between "Easy as it should be" and the organiser section.
         To change the video, edit VIDEO_ID and VIDEO_START (seconds) in the JS below.
         The overlay text sits on the right and fades out while the video plays.
         ============================================================== -->
    <section class="watch" id="watch" aria-label="Live concert videos">
      <div class="watch-frame">
        <div id="ytPlayer"></div>
      </div>
      <div class="watch-shade"></div>
      <div class="watch-text" id="watchText">
        <div class="kicker" id="watchKicker"></div>
        <h2 id="watchHead"></h2>
        <p id="watchCopy"></p>
        <a class="search-button" href="#events" data-scroll="events">Find an event</a>
      </div>
      <!-- controls: appear when you hover the section (or tap it on a phone) -->
      <div class="watch-ctrl" id="watchCtrl">
        <button type="button" id="watchPrev" aria-label="Previous video"><svg viewBox="0 0 24 24"><path d="M15 5l-8 7 8 7z"/></svg></button>
        <button type="button" id="watchPlay" class="big" aria-label="Play or pause"><svg class="i-play" viewBox="0 0 24 24"><path d="M8 5v14l11-7z"/></svg><svg class="i-pause" viewBox="0 0 24 24"><path d="M7 5h4v14H7zM13 5h4v14h-4z"/></svg></button>
        <button type="button" id="watchNext" aria-label="Next video"><svg viewBox="0 0 24 24"><path d="M9 5l8 7-8 7z"/></svg></button>
        <button type="button" id="watchMute" class="txt" aria-label="Sound on or off">Sound off</button>
      </div>
      <div class="watch-dots" id="watchDots"></div>
    </section>

    <!-- ==============================================================
         HOME: FOR ORGANISERS (1 of 2)   *** REWORKED by Moses (Organiser / Admin section owner) ***
         Replaces the original "Sell out, on your terms" block and the first draft of "Become an organiser".
         Headline + bento grid that shows what an organiser gets.
         ============================================================== -->
    <section class="wrap of" id="becomeOrganiser">
      <div class="of-grid">
        <!-- left: the pitch -->
        <div class="of-head">
          <span class="of-tag">For organisers</span>
          <h2>Sell out your event,<br><em>on your terms.</em></h2>
          <p>Create an event in minutes, give its page the look it deserves, and watch tickets sell from one dashboard. Custom ticket types, instant publishing, live sales and payouts, all in one place.</p>
          <div class="of-actions">
            <button class="search-button sell-btn" type="button">Start selling</button>
            <a class="pill" href="#orgHow" data-scroll="orgHow">See how it works</a>
          </div>
        </div>

        <!-- right: a small preview of the event page an organiser gets -->
        <div class="mock">
          <div class="mock-top">
            <span class="mock-dot"></span><span class="mock-dot"></span><span class="mock-dot"></span>
            <span class="mock-url">eventhub / your-event</span>
          </div>
          <!-- the banner and date band change by themselves, event by event (no dots, no controls) -->
          <div class="mock-stage" id="mockStage">
<?php $mockEvents = array_slice($liveEvents, 0, 6); if (!$mockEvents) { $mockEvents = [['name' => 'Your event name', 'category' => 'Concert', 'date' => 'Fri 4 Dec · 7:30 PM', 'cover' => '']]; } ?>
<?php foreach ($mockEvents as $i => $ev): ?>
            <div class="mock-slide<?= $i === 0 ? ' on' : '' ?>">
              <div class="mock-hero"<?= $ev['cover'] ? ' style="background-image:linear-gradient(180deg,rgba(23,22,21,.25),rgba(23,22,21,.8)),url(\'' . htmlspecialchars($ev['cover']) . '\')"' : '' ?>>
                <span class="mock-pill"><?= htmlspecialchars($ev['category']) ?></span>
                <b><?= htmlspecialchars($ev['name']) ?></b>
              </div>
              <div class="mock-band"><?= htmlspecialchars($ev['date']) ?></div>
            </div>
<?php endforeach; ?>
          </div>
          <div class="mock-body">
            <div class="mock-row"><span>Speakers</span><span class="mock-faces"><i>A</i><i>K</i><i>N</i><i>+3</i></span></div>
            <div class="mock-row"><span>Tickets</span><span class="mock-tix"><em>General <b>$45</b></em><em>VIP <b>$135</b></em></span></div>
          </div>
        </div>
      </div>
    </section>

    <!-- ==============================================================
         HOME: FOR ORGANISERS (2 of 2)   *** REWORKED by Moses ***
         Four step cards the visitor can scroll through, then a call-to-action band with live numbers.
         "Start selling" goes to the organiser dashboard / sign-up (SELL_URL in the script).
         ============================================================== -->
    <section class="wrap of-how" id="orgHow">
      <div class="of-how-head">
        <h2>How selling works<br><span>Step by step</span></h2>
      </div>
      <div class="of-steps">
        <article class="of-card c1"><span class="of-n">01</span><div><h3>Create your event</h3><p>Add the title, date, venue and a cover picture. Save it as a draft until you are ready.</p></div><span class="of-ico"><svg viewBox="0 0 24 24"><path d="M12 5v14M5 12h14"/></svg></span></article>
        <article class="of-card c2"><span class="of-n">02</span><div><h3>Add your tickets</h3><p>Create ticket types such as General or VIP, each with its own price and number of tickets.</p></div><span class="of-ico"><svg viewBox="0 0 24 24"><path d="M3 9a2 2 0 0 0 0 6v3h18v-3a2 2 0 0 1 0-6V6H3z"/></svg></span></article>
        <article class="of-card c3"><span class="of-n">03</span><div><h3>Style your page</h3><p>Pick your colours, write a headline and add the speakers or artists people are coming to see.</p></div><span class="of-ico"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="8"/><path d="M12 4v16"/></svg></span></article>
        <article class="of-card c4"><span class="of-n">04</span><div><h3>Publish and sell</h3><p>Go live in one click. Watch orders come in and keep an eye on revenue and payouts.</p></div><span class="of-ico"><svg viewBox="0 0 24 24"><path d="M5 17l5-5 4 4 5-8"/></svg></span></article>
      </div>

      <div class="of-band">
        <div>
          <h2>Ready to sell out your next event?</h2>
          <p>Organisers use EventHub to fill rooms, sell every ticket type and get paid. Your event could be next.</p>
          <button class="search-button sell-btn" type="button">Start selling</button>
        </div>
        <div class="of-stats">
          <div><strong><?= htmlspecialchars($bandStats['tickets']) ?></strong><span>Tickets sold</span></div>
          <div><strong><?= htmlspecialchars($bandStats['events']) ?></strong><span>Events published</span></div>
          <div><strong><?= htmlspecialchars($bandStats['money']) ?></strong><span>Money made</span></div>
        </div>
      </div>
    </section>
    <!-- END REWORKED by Moses: FOR ORGANISERS -->

    <!-- ==============================================================
         ADDED by Moses: WHAT PEOPLE SAY ABOUT US
         Clean white band under "Ready to sell out". The cards slide in
         from the right and out on the left in a slow loop (CSS only).
         NOTE: these are SAMPLE comments written for the demo (not real
         customers). Replace them with real reviews before launch.
         Edit the text inside .rv-card blocks below.
         ============================================================== -->
    <section class="reviews" id="reviews">
      <svg width="0" height="0" style="position:absolute" aria-hidden="true"><defs><linearGradient id="igGrad" x1="0" y1="1" x2="1" y2="0"><stop offset="0" stop-color="#FEDA75"/><stop offset=".35" stop-color="#FA7E1E"/><stop offset=".6" stop-color="#D62976"/><stop offset=".85" stop-color="#962FBF"/><stop offset="1" stop-color="#4F5BD5"/></linearGradient></defs></svg>
      <div class="wrap">
        <div class="kicker">Loved by fans and organisers</div>
        <h2>What people say about us</h2>
        <div class="rv-icons" aria-hidden="true"><svg class="ic-x" viewBox="0 0 24 24"><path d="M18.2 2h3.3l-7.2 8.3L22.8 22h-6.6l-5.2-6.8L5 22H1.7l7.7-8.8L1.2 2H8l4.7 6.2zm-1.2 18h1.8L7.1 3.9H5.1z"/></svg><svg class="ic-instagram" viewBox="0 0 24 24"><path d="M7.5 2h9A5.5 5.5 0 0 1 22 7.5v9a5.5 5.5 0 0 1-5.5 5.5h-9A5.5 5.5 0 0 1 2 16.5v-9A5.5 5.5 0 0 1 7.5 2zm0 2A3.5 3.5 0 0 0 4 7.5v9A3.5 3.5 0 0 0 7.5 20h9a3.5 3.5 0 0 0 3.5-3.5v-9A3.5 3.5 0 0 0 16.5 4zM12 7a5 5 0 1 1 0 10 5 5 0 0 1 0-10zm0 2a3 3 0 1 0 0 6 3 3 0 0 0 0-6zm5.3-3.2a1.2 1.2 0 1 1 0 2.4 1.2 1.2 0 0 1 0-2.4z"/></svg><svg class="ic-whatsapp" viewBox="0 0 24 24"><path d="M12 2a10 10 0 0 0-8.6 15.1L2 22l5-1.3A10 10 0 1 0 12 2zm0 2a8 8 0 1 1-4.2 14.8l-.3-.2-2.9.8.8-2.8-.2-.3A8 8 0 0 1 12 4zM8.6 7.5c-.2 0-.5.1-.7.4-.3.3-1 1-1 2.4s1 2.8 1.2 3c.1.2 2 3.200 5 4.400 2.500 1 3 .8 3.500.7.600-.1 1.800-.7 2-1.400.3-.7.300-1.300.2-1.400-.1-.1-.3-.2-.700-.4l-1.900-.9c-.3-.1-.5-.1-.7.1l-.9 1.100c-.2.200-.3.200-.7.100-.3-.2-1.300-.5-2.400-1.500-.9-.8-1.500-1.800-1.700-2.100-.2-.3 0-.5.100-.6l.5-.6.3-.5c.1-.2.100-.4 0-.5l-.9-2.100c-.2-.5-.4-.5-.6-.5z"/></svg><svg class="ic-facebook" viewBox="0 0 24 24"><path d="M13.500 22v-8.200h2.800l.5-3.300h-3.300V8.400c0-.9.300-1.600 1.700-1.600h1.700V3.900c-.3 0-1.300-.1-2.500-.1-2.500 0-4.200 1.500-4.200 4.300v2.400H7.300v3.300h2.900V22z"/></svg><svg class="ic-tiktok" viewBox="0 0 24 24"><path d="M16.600 2h-3.100v13.400a2.900 2.900 0 1 1-2.900-2.900c.3 0 .6 0 .8.100V9.400a6 6 0 1 0 5.200 5.900V8.800a7.500 7.500 0 0 0 4.300 1.400V7.100A4.400 4.400 0 0 1 16.600 2z"/></svg></div>
      </div>
      <div class="rv-window">
        <div class="rv-track"><figure class="rv-card"><div class="rv-top"><img class="rv-av" src="../Images/reviews/jordan.jpg" alt=""><div><b>Jordan M.</b><small>@jordanm</small></div><span class="rv-pl"><svg class="ic-x" viewBox="0 0 24 24"><path d="M18.2 2h3.3l-7.2 8.3L22.8 22h-6.6l-5.2-6.8L5 22H1.7l7.7-8.8L1.2 2H8l4.7 6.2zm-1.2 18h1.8L7.1 3.9H5.1z"/></svg></span></div><blockquote>This is so sick! Went to my first show here last May and got my ticket in like two minutes. Way cheaper than the other sites.</blockquote></figure><figure class="rv-card"><div class="rv-top"><img class="rv-av" src="../Images/reviews/priya.jpg" alt=""><div><b>Priya S.</b><small>priya.shah</small></div><span class="rv-pl"><svg class="ic-instagram" viewBox="0 0 24 24"><path d="M7.5 2h9A5.5 5.5 0 0 1 22 7.5v9a5.5 5.5 0 0 1-5.5 5.5h-9A5.5 5.5 0 0 1 2 16.5v-9A5.5 5.5 0 0 1 7.5 2zm0 2A3.5 3.5 0 0 0 4 7.5v9A3.5 3.5 0 0 0 7.5 20h9a3.5 3.5 0 0 0 3.5-3.5v-9A3.5 3.5 0 0 0 16.5 4zM12 7a5 5 0 1 1 0 10 5 5 0 0 1 0-10zm0 2a3 3 0 1 0 0 6 3 3 0 0 0 0-6zm5.3-3.2a1.2 1.2 0 1 1 0 2.4 1.2 1.2 0 0 1 0-2.4z"/></svg></span></div><blockquote>Picked my seats, paid, done. My tickets were waiting in My tickets at the door. Perfect.</blockquote></figure><figure class="rv-card"><div class="rv-top"><img class="rv-av" src="../Images/reviews/devon.jpg" alt=""><div><b>Devon K.</b><small>Devon Kowalski</small></div><span class="rv-pl"><svg class="ic-facebook" viewBox="0 0 24 24"><path d="M13.500 22v-8.200h2.800l.5-3.300h-3.300V8.400c0-.9.300-1.600 1.700-1.600h1.700V3.900c-.3 0-1.300-.1-2.500-.1-2.500 0-4.200 1.500-4.200 4.300v2.400H7.300v3.300h2.900V22z"/></svg></span></div><blockquote>Our whole group found the same night and sat together. No stress, no hidden fees. Love this platform.</blockquote></figure><figure class="rv-card"><div class="rv-top"><img class="rv-av" src="../Images/reviews/amara.jpg" alt=""><div><b>Amara O.</b><small>+1 (250) ••• ••42</small></div><span class="rv-pl"><svg class="ic-whatsapp" viewBox="0 0 24 24"><path d="M12 2a10 10 0 0 0-8.6 15.1L2 22l5-1.3A10 10 0 1 0 12 2zm0 2a8 8 0 1 1-4.2 14.8l-.3-.2-2.9.8.8-2.8-.2-.3A8 8 0 0 1 12 4zM8.6 7.5c-.2 0-.5.1-.7.4-.3.3-1 1-1 2.4s1 2.8 1.2 3c.1.2 2 3.200 5 4.400 2.500 1 3 .8 3.500.7.600-.1 1.800-.7 2-1.400.3-.7.300-1.300.2-1.400-.1-.1-.3-.2-.700-.4l-1.900-.9c-.3-.1-.5-.1-.7.1l-.9 1.100c-.2.200-.3.200-.7.100-.3-.2-1.300-.5-2.400-1.500-.9-.8-1.500-1.800-1.700-2.100-.2-.3 0-.5.100-.6l.5-.6.3-.5c.1-.2.100-.4 0-.5l-.9-2.100c-.2-.5-.4-.5-.6-.5z"/></svg></span></div><blockquote>Sent the link to my friends and we all booked before lunch. Honestly the easiest ticket site I have used.</blockquote></figure><figure class="rv-card"><div class="rv-top"><img class="rv-av" src="../Images/reviews/liam.jpg" alt=""><div><b>Liam T.</b><small>@liamtkl</small></div><span class="rv-pl"><svg class="ic-x" viewBox="0 0 24 24"><path d="M18.2 2h3.3l-7.2 8.3L22.8 22h-6.6l-5.2-6.8L5 22H1.7l7.7-8.8L1.2 2H8l4.7 6.2zm-1.2 18h1.8L7.1 3.9H5.1z"/></svg></span></div><blockquote>Cheap, fast and the event page actually tells you what to expect. Already booked the next one.</blockquote></figure><figure class="rv-card"><div class="rv-top"><img class="rv-av" src="../Images/reviews/sofia.jpg" alt=""><div><b>Sofia R.</b><small>sofia.rr</small></div><span class="rv-pl"><svg class="ic-instagram" viewBox="0 0 24 24"><path d="M7.5 2h9A5.5 5.5 0 0 1 22 7.5v9a5.5 5.5 0 0 1-5.5 5.5h-9A5.5 5.5 0 0 1 2 16.5v-9A5.5 5.5 0 0 1 7.5 2zm0 2A3.5 3.5 0 0 0 4 7.5v9A3.5 3.5 0 0 0 7.5 20h9a3.5 3.5 0 0 0 3.5-3.5v-9A3.5 3.5 0 0 0 16.5 4zM12 7a5 5 0 1 1 0 10 5 5 0 0 1 0-10zm0 2a3 3 0 1 0 0 6 3 3 0 0 0 0-6zm5.3-3.2a1.2 1.2 0 1 1 0 2.4 1.2 1.2 0 0 1 0-2.4z"/></svg></span></div><blockquote>Found a rooftop night I would never have seen otherwise. The seat map made it so easy.</blockquote></figure><figure class="rv-card"><div class="rv-top"><img class="rv-av" src="../Images/reviews/marcus.jpg" alt=""><div><b>Marcus B.</b><small>Marcus Bell</small></div><span class="rv-pl"><svg class="ic-facebook" viewBox="0 0 24 24"><path d="M13.500 22v-8.200h2.800l.5-3.300h-3.300V8.400c0-.9.300-1.600 1.700-1.600h1.700V3.900c-.3 0-1.300-.1-2.500-.1-2.500 0-4.200 1.500-4.200 4.300v2.400H7.300v3.300h2.900V22z"/></svg></span></div><blockquote>Organiser here. Published my event in minutes and watched the tickets go. Sold out in a week.</blockquote></figure><figure class="rv-card"><div class="rv-top"><img class="rv-av" src="../Images/reviews/hana.jpg" alt=""><div><b>Hana W.</b><small>@hanaw</small></div><span class="rv-pl"><svg class="ic-tiktok" viewBox="0 0 24 24"><path d="M16.600 2h-3.100v13.400a2.900 2.900 0 1 1-2.900-2.900c.3 0 .6 0 .8.100V9.400a6 6 0 1 0 5.200 5.900V8.800a7.500 7.500 0 0 0 4.300 1.400V7.100A4.400 4.400 0 0 1 16.600 2z"/></svg></span></div><blockquote>Showed my ticket at the door and walked straight in. Zero drama. Five stars.</blockquote></figure><figure class="rv-card"><div class="rv-top"><img class="rv-av" src="../Images/reviews/jordan.jpg" alt=""><div><b>Jordan M.</b><small>@jordanm</small></div><span class="rv-pl"><svg class="ic-x" viewBox="0 0 24 24"><path d="M18.2 2h3.3l-7.2 8.3L22.8 22h-6.6l-5.2-6.8L5 22H1.7l7.7-8.8L1.2 2H8l4.7 6.2zm-1.2 18h1.8L7.1 3.9H5.1z"/></svg></span></div><blockquote>This is so sick! Went to my first show here last May and got my ticket in like two minutes. Way cheaper than the other sites.</blockquote></figure><figure class="rv-card"><div class="rv-top"><img class="rv-av" src="../Images/reviews/priya.jpg" alt=""><div><b>Priya S.</b><small>priya.shah</small></div><span class="rv-pl"><svg class="ic-instagram" viewBox="0 0 24 24"><path d="M7.5 2h9A5.5 5.5 0 0 1 22 7.5v9a5.5 5.5 0 0 1-5.5 5.5h-9A5.5 5.5 0 0 1 2 16.5v-9A5.5 5.5 0 0 1 7.5 2zm0 2A3.5 3.5 0 0 0 4 7.5v9A3.5 3.5 0 0 0 7.5 20h9a3.5 3.5 0 0 0 3.5-3.5v-9A3.5 3.5 0 0 0 16.5 4zM12 7a5 5 0 1 1 0 10 5 5 0 0 1 0-10zm0 2a3 3 0 1 0 0 6 3 3 0 0 0 0-6zm5.3-3.2a1.2 1.2 0 1 1 0 2.4 1.2 1.2 0 0 1 0-2.4z"/></svg></span></div><blockquote>Picked my seats, paid, done. My tickets were waiting in My tickets at the door. Perfect.</blockquote></figure><figure class="rv-card"><div class="rv-top"><img class="rv-av" src="../Images/reviews/devon.jpg" alt=""><div><b>Devon K.</b><small>Devon Kowalski</small></div><span class="rv-pl"><svg class="ic-facebook" viewBox="0 0 24 24"><path d="M13.500 22v-8.200h2.800l.5-3.300h-3.300V8.400c0-.9.300-1.600 1.700-1.600h1.700V3.900c-.3 0-1.300-.1-2.500-.1-2.500 0-4.200 1.500-4.200 4.300v2.400H7.300v3.300h2.900V22z"/></svg></span></div><blockquote>Our whole group found the same night and sat together. No stress, no hidden fees. Love this platform.</blockquote></figure><figure class="rv-card"><div class="rv-top"><img class="rv-av" src="../Images/reviews/amara.jpg" alt=""><div><b>Amara O.</b><small>+1 (250) ••• ••42</small></div><span class="rv-pl"><svg class="ic-whatsapp" viewBox="0 0 24 24"><path d="M12 2a10 10 0 0 0-8.6 15.1L2 22l5-1.3A10 10 0 1 0 12 2zm0 2a8 8 0 1 1-4.2 14.8l-.3-.2-2.9.8.8-2.8-.2-.3A8 8 0 0 1 12 4zM8.6 7.5c-.2 0-.5.1-.7.4-.3.3-1 1-1 2.4s1 2.8 1.2 3c.1.2 2 3.200 5 4.400 2.500 1 3 .8 3.500.7.600-.1 1.800-.7 2-1.400.3-.7.300-1.300.2-1.400-.1-.1-.3-.2-.700-.4l-1.900-.9c-.3-.1-.5-.1-.7.1l-.9 1.100c-.2.200-.3.200-.7.100-.3-.2-1.300-.5-2.400-1.500-.9-.8-1.500-1.800-1.700-2.100-.2-.3 0-.5.100-.6l.5-.6.3-.5c.1-.2.100-.4 0-.5l-.9-2.100c-.2-.5-.4-.5-.6-.5z"/></svg></span></div><blockquote>Sent the link to my friends and we all booked before lunch. Honestly the easiest ticket site I have used.</blockquote></figure><figure class="rv-card"><div class="rv-top"><img class="rv-av" src="../Images/reviews/liam.jpg" alt=""><div><b>Liam T.</b><small>@liamtkl</small></div><span class="rv-pl"><svg class="ic-x" viewBox="0 0 24 24"><path d="M18.2 2h3.3l-7.2 8.3L22.8 22h-6.6l-5.2-6.8L5 22H1.7l7.7-8.8L1.2 2H8l4.7 6.2zm-1.2 18h1.8L7.1 3.9H5.1z"/></svg></span></div><blockquote>Cheap, fast and the event page actually tells you what to expect. Already booked the next one.</blockquote></figure><figure class="rv-card"><div class="rv-top"><img class="rv-av" src="../Images/reviews/sofia.jpg" alt=""><div><b>Sofia R.</b><small>sofia.rr</small></div><span class="rv-pl"><svg class="ic-instagram" viewBox="0 0 24 24"><path d="M7.5 2h9A5.5 5.5 0 0 1 22 7.5v9a5.5 5.5 0 0 1-5.5 5.5h-9A5.5 5.5 0 0 1 2 16.5v-9A5.5 5.5 0 0 1 7.5 2zm0 2A3.5 3.5 0 0 0 4 7.5v9A3.5 3.5 0 0 0 7.5 20h9a3.5 3.5 0 0 0 3.5-3.5v-9A3.5 3.5 0 0 0 16.5 4zM12 7a5 5 0 1 1 0 10 5 5 0 0 1 0-10zm0 2a3 3 0 1 0 0 6 3 3 0 0 0 0-6zm5.3-3.2a1.2 1.2 0 1 1 0 2.4 1.2 1.2 0 0 1 0-2.4z"/></svg></span></div><blockquote>Found a rooftop night I would never have seen otherwise. The seat map made it so easy.</blockquote></figure><figure class="rv-card"><div class="rv-top"><img class="rv-av" src="../Images/reviews/marcus.jpg" alt=""><div><b>Marcus B.</b><small>Marcus Bell</small></div><span class="rv-pl"><svg class="ic-facebook" viewBox="0 0 24 24"><path d="M13.500 22v-8.200h2.800l.5-3.300h-3.300V8.400c0-.9.300-1.600 1.700-1.600h1.700V3.900c-.3 0-1.300-.1-2.500-.1-2.500 0-4.200 1.500-4.200 4.300v2.400H7.300v3.300h2.900V22z"/></svg></span></div><blockquote>Organiser here. Published my event in minutes and watched the tickets go. Sold out in a week.</blockquote></figure><figure class="rv-card"><div class="rv-top"><img class="rv-av" src="../Images/reviews/hana.jpg" alt=""><div><b>Hana W.</b><small>@hanaw</small></div><span class="rv-pl"><svg class="ic-tiktok" viewBox="0 0 24 24"><path d="M16.600 2h-3.100v13.400a2.900 2.900 0 1 1-2.900-2.900c.3 0 .6 0 .8.100V9.400a6 6 0 1 0 5.200 5.900V8.800a7.500 7.500 0 0 0 4.300 1.400V7.100A4.400 4.400 0 0 1 16.600 2z"/></svg></span></div><blockquote>Showed my ticket at the door and walked straight in. Zero drama. Five stars.</blockquote></figure></div>
      </div>
    </section>
    <!-- END ADDED by Moses: reviews -->

    <!-- ==============================================================
         VIEW: BROWSE
         Filter bar + results (cards injected by renderBrowse())
         ============================================================== -->
    <section class="wrap workflow-page" id="browsePage" hidden>
      <button class="workflow-back" type="button" data-go="home">← Back to EventHub</button>
      <div class="page-top"><span class="eyebrow">THE GOOD STUFF</span><h1>Discover events<span style="color:var(--coral)">.</span></h1><p>Find concerts, sport, theatre and experiences happening around you.</p></div>
      <div class="filter-panel">
        <label>Keyword<input id="browseKeyword" type="search" placeholder="Event, venue or type"></label>
        <label>Category<select id="browseCategory"><option value="all">Any category</option></select></label>
        <label>Location<input id="browseLocation" type="text" value="" placeholder="Any city"></label>
        <label>When<select id="browseWhen"><option value="any">Any time</option><option value="week">This week</option><option value="weekend">This weekend</option><option value="month">This month</option></select></label>
        <button class="search-button" id="browseSearch" type="button">Search</button>
      </div>
      <div class="workflow-count"><span id="browseCount">All events</span><span>Sorted by date</span></div>
      <div class="workflow-grid" id="browseGrid"></div>
      <div class="empty-state" id="browseEmpty">No events match those filters.</div>
    </section>

    <!-- ==============================================================
         VIEW: EVENT DETAILS
         Content injected by openDetails()
         ============================================================== -->
    <section class="wrap workflow-page" id="detailsPage" hidden>
      <button class="workflow-back" type="button" data-go="browse">← Back to events</button>
      <div id="detailsContent"></div>
    </section>

    <!-- ==============================================================
         VIEW: CHOOSE SEATS
         Seat buttons injected by renderSeats()
         ============================================================== -->
    <section class="wrap workflow-page" id="seatsPage" hidden>
      <button class="workflow-back" type="button" data-go="details">← Back to event</button>
      <div class="page-top"><span class="eyebrow">MAKE IT YOURS</span><h1>Choose your seats<span style="color:var(--coral)">.</span></h1><p>Select the seats you want on the seating map.</p></div>
      <div class="seat-layout">
        <div class="panel-card"><div class="seat-stage">STAGE</div><div class="seat-map" id="seatMap" aria-label="Interactive seat selection"></div><div class="seat-legend"><span><i class="seat-dot"></i>Available</span><span><i class="seat-dot selected"></i>Selected</span><span><i class="seat-dot occupied"></i>Unavailable</span></div></div>
        <aside class="panel-card"><span class="eyebrow">YOUR SELECTION</span><h3 id="seatEventName">Event</h3><div class="selected-list" id="selectedSeatList">No seats selected yet.</div><div class="order-total"><span>Total</span><strong id="seatTotal">$0.00</strong></div><button class="search-button full-button" id="continueCheckout" type="button" disabled>Continue to checkout</button><p class="fine-print" style="margin-top:12px">Demo only. Seat availability is not reserved in a database.</p></aside>
      </div>
    </section>

    <!-- ==============================================================
         VIEW: CHECKOUT
         Demo form - no payment is taken
         ============================================================== -->
    <section class="wrap workflow-page" id="checkoutPage" hidden>
      <button class="workflow-back" type="button" data-go="seats">← Back to seats</button>
      <div class="page-top"><span class="eyebrow">ALMOST THERE</span><h1>Checkout<span style="color:var(--coral)">.</span></h1><p>Enter your details and review your order.</p></div>
      <div class="checkout-layout">
        <form class="checkout-form" id="checkoutForm">
          <h2>Your details</h2>
          <div class="form-row"><label>First name<input name="firstName" required autocomplete="given-name" placeholder="First name"></label><label>Last name<input name="lastName" required autocomplete="family-name" placeholder="Last name"></label></div>
          <label>Email address<input name="email" type="email" required autocomplete="email" placeholder="you@example.com"></label>
          <label class="check-row"><input type="checkbox" required> I agree to the terms and conditions.</label>
          <button class="search-button full-button" type="submit">Place demo order</button>
          <p class="fine-print">This is a frontend demonstration. No payment is collected. Add server-side validation and payment processing in your PHP backend.</p>
        </form>
        <aside class="panel-card"><span class="eyebrow">ORDER SUMMARY</span><h3 id="checkoutEventName">Event</h3><div class="selected-list" id="checkoutSeatList"></div><div class="order-total"><span>Total</span><strong id="checkoutTotal">$0.00</strong></div></aside>
      </div>
    </section>

    <!-- ==============================================================
         VIEW: CONFIRMATION
         Summary injected by the checkout submit handler
         ============================================================== -->
    <section class="wrap workflow-page" id="confirmationPage" hidden>
      <div class="confirmation-card"><div class="success-mark">✓</div><span class="eyebrow">YOU'RE ALL SET</span><h1>It's a date<span style="color:var(--coral)">.</span></h1><p>Your demo order has been created. Your tickets are now listed in My Tickets.</p><div class="confirmation-summary" id="confirmationSummary"></div><button class="search-button" type="button" data-go="tickets">View my tickets</button> <button class="pill" type="button" data-go="browse">Discover more events</button></div>
    </section>

    <!-- ==============================================================
         VIEW: MY TICKETS
         List injected by renderTickets()
         ============================================================== -->
    <section class="wrap workflow-page" id="ticketsPage" hidden>
      <div class="page-top"><span class="eyebrow">ALL IN ONE PLACE</span><h1>My tickets<span style="color:var(--coral)">.</span></h1><p>Your upcoming plans and booking details.</p></div>
      <div class="ticket-list" id="myTickets"></div>
    </section>

  </main>

  <!-- ==============================================================
       HTML: FOOTER
       ============================================================== -->
  <footer>
    <div class="wrap">
      <div class="footer-grid">
        <div class="footer-brand"><a class="brand" href="#"><img src="../Images/brand/logo-full.svg" alt="EventHub" style="height:30px;width:auto;display:block"></a><p>Events and tickets, simply. Make room for more of what you love.</p></div>
        <div class="footer-col"><h4>Discover</h4><a href="#events" data-filter="Concert">Concerts</a><a href="#events" data-filter="Sport">Sport</a><a href="#events" data-filter="Theatre">Theatre</a><a href="#events">Conferences</a><a href="<?= htmlspecialchars($ticketsUrl) ?>">My tickets</a></div>
        <div class="footer-col"><h4>Organisers</h4><a href="#becomeOrganiser" data-scroll="becomeOrganiser">Create an event</a><a href="#becomeOrganiser" data-scroll="becomeOrganiser">Ticket types</a><a href="#orgHow" data-scroll="orgHow">How selling works</a><a class="sell-link" href="#orgHow" data-scroll="orgHow">Payouts</a></div>
        <div class="footer-col"><h4>About us</h4><a href="#about">About</a><a href="#about">Help centre</a><a href="#about">Terms</a><a href="#about">Privacy</a></div>
      </div>
      <div class="copyright"><span>© 2026 EventHub. All rights reserved.</span><span>Made for nights worth remembering.</span></div>
    </div>
  </footer>

  <!-- ==============================================================
       JS: PAGE SCRIPT
       All behaviour for this page. Sections: config, profile menu, demo data, navigation, browse, details, seats, checkout, tickets, home filters, mobile menu.
       ============================================================== -->
  <script>

// ==============================================================
// JS: CONFIG & SMALL HELPERS
// ==============================================================
// Tickets are kept per signed-in account (demo storage in this browser only).
const TICKET_KEY = 'eventhub_demo_tickets_' + <?= json_encode($user ? (string)$user['UserID'] : 'guest') ?>;

// --- CONST SELL_URL: where "Start selling" leads (profile if signed in, sign-up if not) ---
// CHANGED by Moses: organisers go to their events dashboard, other signed-in users to the profile, guests to sign-up
const SELL_URL = <?= json_encode($user ? (($user['Role'] ?? '') === 'Organizer' ? '../Organiser/controller_organiser.php?cmd=MyEvents' : 'eventhub_profile.php') : 'eventhub_signup.php') ?>;

// --- FUNC esc(): escapes text before it is placed into HTML strings (prevents XSS) ---
const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));

// ==============================================================
// JS: PROFILE DROPDOWN
// Opens on click; closes on outside click or Escape
// ==============================================================
const profileBtn = document.getElementById('profileBtn'), profileDropdown = document.getElementById('profileDropdown');
if (profileBtn && profileDropdown) {
  profileBtn.addEventListener('click', e => {
    e.stopPropagation();
    profileDropdown.hidden = !profileDropdown.hidden;
    profileBtn.setAttribute('aria-expanded', String(!profileDropdown.hidden));
  });
  document.addEventListener('click', e => {
    if (profileDropdown.contains(e.target)) return;
    profileDropdown.hidden = true; profileBtn.setAttribute('aria-expanded', 'false');
  });
  document.addEventListener('keydown', e => { if (e.key === 'Escape') profileDropdown.hidden = true; });
}

// --- JS: the event preview in "For organisers" changes event by event on its own (ADDED by Moses) ---
(function(){
  const slides=[...document.querySelectorAll('#mockStage .mock-slide')];
  if(slides.length<2) return;
  let cur=0;
  setInterval(()=>{slides[cur].classList.remove('on');cur=(cur+1)%slides.length;slides[cur].classList.add('on');},3500);
})();

// --- JS: hero carousel (ADDED by Moses): fades to the next event every 4 seconds; the dots jump to an event ---
(function(){
  const slides=[...document.querySelectorAll('#banner .banner-slide')], dots=[...document.querySelectorAll('#banner .banner-dots span')];
  if(slides.length<2) return;
  let cur=0, timer;
  const show=i=>{cur=(i+slides.length)%slides.length;slides.forEach((el,k)=>el.classList.toggle('on',k===cur));dots.forEach((d,k)=>d.classList.toggle('on',k===cur));};
  const start=()=>{clearInterval(timer);timer=setInterval(()=>show(cur+1),4000);};
  dots.forEach((d,k)=>d.addEventListener('click',()=>{show(k);start();}));
  start();
})();

// --- JS: "Start selling" button ---
document.querySelectorAll('.sell-btn').forEach(btn => btn.addEventListener('click', () => { location.href = SELL_URL; }));


// ==============================================================
// JS: DEMO EVENT DATA
// Sample events used by Browse, Details, Seats and Checkout
// ==============================================================
// CHANGED by Moses: live events from the database (see PHP: LIVE EVENTS at the top of this file)
const events = <?= json_encode($liveEvents, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
const SEATS_BASE = <?= json_encode($seatsBase) ?>;
const IS_SIGNED_IN = <?= json_encode((bool)$user) ?>;


// --- JS: APP STATE - currentEvent (open event), selectedSeats, currentOrder (last order placed) ---
let currentEvent=null, selectedSeats=[], currentOrder=null;

// --- FUNC money(): formats a number as $12.34 ---
const money=n=>'$'+Number(n).toFixed(2);

// ==============================================================
// JS: VIEW NAVIGATION
// FUNC showPage(name): shows one view, hides the others, and shows the home sections only for "home"
// ==============================================================
function showPage(name){
  const pages=['browsePage','detailsPage','seatsPage','checkoutPage','confirmationPage','ticketsPage'];
  pages.forEach(id=>{const el=document.getElementById(id); if(el) el.hidden=id!==name+'Page';});
  ['.hero','#events','.steps','#watch','#becomeOrganiser','#orgHow','#reviews'].forEach(selector=>{const el=document.querySelector(selector);if(el)el.hidden=name!=='home';});
  if(name==='browse') renderBrowse();
  if(name==='tickets') renderTickets();
  window.scrollTo({top:0,behavior:'smooth'});
  document.getElementById('mainNav')?.classList.remove('open');
  document.getElementById('menuToggle')?.setAttribute('aria-expanded','false');
}

// ==============================================================
// JS (ADDED by Moses): full-width video carousel
// Three concert videos play one after another (muted, in view). The text on the right changes with each one.
// To change a video edit WATCH_SLIDES: id = the YouTube video id, start = second to start from.
// The play/pause, next/previous and sound buttons show when you hover the section (tap it on a phone).
// ==============================================================
const WATCH_SLIDES=[
 {id:'p5TGgp8t440',start:30,kicker:'Live rock',head:'Feel the thunder.',text:'Packed arenas, huge lights and a crowd that knows every word. Find your next big night and be in the room.'},
 {id:'Yo98PdmGzvo',start:20,kicker:'Orchestral nights',head:'Hear it in the room.',text:'Full orchestras, film scores and sound you can feel in your chest. Pick your seats in minutes.'},
 {id:'WodkC_SlHkQ',start:60,kicker:'Concert hall',head:'A night you will never forget.',text:'From legendary halls to local stages, book the tickets you want and keep them on your phone.'}
];
const WATCH_SECONDS=14;               // how long each video shows before the next one
let ytp=null, wIdx=0, wTimer=null, wUserPaused=false, wInView=false, wReady=false, wCtrlTimer=null;
const wEl=document.getElementById('watch');
(function(){const t=document.createElement('script');t.src='https://www.youtube.com/iframe_api';document.head.appendChild(t);
 const dots=document.getElementById('watchDots');WATCH_SLIDES.forEach((s,i)=>{const d=document.createElement('i');d.addEventListener('click',()=>watchGo(i));dots.appendChild(d);});})();
// --- FUNC watchText(i): swaps the overlay text with a small fade, updates dots and the poster picture
function watchText(i){
 const box=document.getElementById('watchText'),s=WATCH_SLIDES[i];
 box.classList.add('swap');
 setTimeout(()=>{document.getElementById('watchKicker').textContent=s.kicker;document.getElementById('watchHead').textContent=s.head;document.getElementById('watchCopy').textContent=s.text;box.classList.remove('swap');},300);
 wEl.style.backgroundImage="url('https://i.ytimg.com/vi/"+s.id+"/maxresdefault.jpg')";
 wEl.style.setProperty('--dur',WATCH_SECONDS+'s');
 document.querySelectorAll('#watchDots i').forEach((d,k)=>{d.classList.remove('on');if(k===i){void d.offsetWidth;d.classList.add('on');}});
}
// --- FUNC watchGo(i): shows slide i and loads its video
function watchGo(i){
 wIdx=(i+WATCH_SLIDES.length)%WATCH_SLIDES.length;
 watchText(wIdx);
 wEl.classList.remove('started');
 if(wReady){ytp.loadVideoById({videoId:WATCH_SLIDES[wIdx].id,startSeconds:WATCH_SLIDES[wIdx].start});if(wUserPaused||!wInView){ytp.pauseVideo();}}
 watchTimer();
}
// --- FUNC watchTimer(): restarts the countdown to the next slide (only counts while playing)
function watchTimer(){clearTimeout(wTimer);if(wUserPaused||!wInView)return;wTimer=setTimeout(()=>watchGo(wIdx+1),WATCH_SECONDS*1000);}
window.onYouTubeIframeAPIReady=function(){
 ytp=new YT.Player('ytPlayer',{videoId:WATCH_SLIDES[0].id,playerVars:{controls:0,rel:0,modestbranding:1,playsinline:1,start:WATCH_SLIDES[0].start,autoplay:0,mute:1,disablekb:1,iv_load_policy:3,fs:0},
  events:{
   onReady:()=>{wReady=true;ytp.mute();if(wInView&&!wUserPaused)ytp.playVideo();},
   onStateChange:e=>{
     if(e.data===YT.PlayerState.PLAYING){wEl.classList.add('is-playing','started');wEl.classList.remove('paused');}
     else if(e.data===YT.PlayerState.PAUSED){wEl.classList.remove('is-playing');wEl.classList.add('paused');}
     else if(e.data===YT.PlayerState.ENDED){watchGo(wIdx+1);}
   },
   onError:()=>watchGo(wIdx+1)   // a video that cannot be embedded is skipped
  }});
};
// play only while the section is on screen
new IntersectionObserver(en=>{wInView=en[0].isIntersecting;if(!wReady)return;
 if(wInView&&!wUserPaused){ytp.playVideo();watchTimer();}else if(!wInView){ytp.pauseVideo();clearTimeout(wTimer);}
},{threshold:.35}).observe(wEl);
watchText(0);
document.getElementById('watchPlay').addEventListener('click',()=>{
 if(!wReady)return;
 if(ytp.getPlayerState()===1){wUserPaused=true;ytp.pauseVideo();clearTimeout(wTimer);}
 else{wUserPaused=false;ytp.playVideo();watchTimer();document.querySelector('#watchDots i.on')?.classList.remove('on');void wEl.offsetWidth;document.querySelectorAll('#watchDots i')[wIdx].classList.add('on');}
});
document.getElementById('watchNext').addEventListener('click',()=>{wUserPaused=false;watchGo(wIdx+1);});
document.getElementById('watchPrev').addEventListener('click',()=>{wUserPaused=false;watchGo(wIdx-1);});
document.getElementById('watchMute').addEventListener('click',()=>{if(!wReady)return;const b=document.getElementById('watchMute');if(ytp.isMuted()){ytp.unMute();b.textContent='Sound on';}else{ytp.mute();b.textContent='Sound off';}});
// phones: tap the video to show the buttons for a few seconds
wEl.addEventListener('click',e=>{if(e.target.closest('.watch-ctrl, .watch-text a'))return;wEl.classList.add('show-ctrl');clearTimeout(wCtrlTimer);wCtrlTimer=setTimeout(()=>wEl.classList.remove('show-ctrl'),3500);});

// --- FUNC goHome(): back to the home sections ---
function goHome(){showPage('home');document.getElementById('mainNav')?.classList.remove('open');}

// --- JS: click routing - [data-go] and [data-open-page] buttons switch views ---
document.addEventListener('click',e=>{
 const go=e.target.closest('[data-go]'); if(go){e.preventDefault();const target=go.dataset.go;if(target==='home')goHome();else showPage(target);return;}
 const open=e.target.closest('[data-open-page]'); if(open){e.preventDefault();showPage(open.dataset.openPage);}
});

// ==============================================================
// JS: BROWSE - rendering & filtering
// FUNC artClass(): picks the artwork CSS class for an event
// ==============================================================
function artClass(art){return art==='stage'?'stage':art==='cup'?'cup':'comedy';}
// CHANGED by Moses: inline style that shows the event's cover picture when it has one
function coverStyle(ev){return ev.cover?` style="background:url('${esc(ev.cover)}') center / cover no-repeat"`:'';}

// --- FUNC eventCard(): HTML for one event card ---
function eventCard(ev){return `<article class="workflow-card"><div class="event-art ${artClass(ev.art)}"${coverStyle(ev)}><span class="category">${esc(ev.category)}</span></div><div class="event-info"><div class="event-date">${ev.date}</div><h3 class="event-title">${esc(ev.name)}</h3><div class="event-bottom"><span class="price">From ${money(ev.price)}</span><button class="ticket-btn" type="button" data-event-id="${ev.id}">View event</button></div></div></article>`;}

// --- FUNC renderBrowse(): applies keyword / category / location filters and redraws the grid ---
function renderBrowse(){
 const term=(document.getElementById('browseKeyword').value||'').trim().toLowerCase();
 const category=document.getElementById('browseCategory').value;
 const place=(document.getElementById('browseLocation').value||'').split(',')[0].trim().toLowerCase();
 const when=document.getElementById('browseWhen').value;
 const found=events.filter(ev=>(category==='all'||ev.category===category)
   &&(!term||[ev.name,ev.category,ev.venue,ev.location,ev.desc].join(' ').toLowerCase().includes(term))
   &&(!place||(ev.location+' '+ev.venue).toLowerCase().includes(place))
   &&inWindow(ev.iso,when));
 document.getElementById('browseGrid').innerHTML=found.map(eventCard).join('');
 document.getElementById('browseCount').textContent=`${found.length} event${found.length===1?'':'s'} found`;
 document.getElementById('browseEmpty').style.display=found.length?'none':'block';
}
// CHANGED by Moses: date window for the "When" filter (any / this week / this weekend / this month)
function inWindow(iso,when){
 if(when==='any'||!iso)return true;
 const d=new Date(iso+'T00:00:00'),now=new Date();now.setHours(0,0,0,0);
 if(when==='week'){const end=new Date(now);end.setDate(end.getDate()+7);return d>=now&&d<=end;}
 if(when==='month')return d.getMonth()===now.getMonth()&&d.getFullYear()===now.getFullYear();
 if(when==='weekend'){const day=now.getDay();const back=day===6?1:day===0?2:day-5;const fri=new Date(now);fri.setDate(now.getDate()+(day>=1&&day<=4?5-day:-back));const sun=new Date(fri);sun.setDate(fri.getDate()+2);return d>=fri&&d<=sun;}
 return true;
}
// CHANGED by Moses: category list is built from the real events (not a fixed 3 types)
(function(){const sel=document.getElementById('browseCategory');[...new Set(events.map(e=>e.category))].sort().forEach(c=>{const o=document.createElement('option');o.value=c;o.textContent=c;sel.appendChild(o);});})();

// --- JS: Browse filter wiring (Search button and Enter key) ---
document.getElementById('browseSearch').addEventListener('click',renderBrowse);
['browseKeyword','browseLocation'].forEach(id=>document.getElementById(id).addEventListener('input',renderBrowse));
['browseCategory','browseWhen'].forEach(id=>document.getElementById(id).addEventListener('change',renderBrowse));
['browseKeyword','browseCategory','browseLocation'].forEach(id=>document.getElementById(id).addEventListener('keydown',e=>{if(e.key==='Enter'){e.preventDefault();renderBrowse();}}));

// ==============================================================
// JS: EVENT DETAILS
// FUNC openDetails(id): builds the details view for an event and shows it
// ==============================================================
function openDetails(id){currentEvent=events.find(ev=>ev.id===String(id));if(!currentEvent)return;selectedSeats=[];
 document.getElementById('detailsContent').innerHTML=`<div class="page-top"><span class="eyebrow">${currentEvent.category}</span><h1>${esc(currentEvent.name)}<span style="color:var(--coral)">.</span></h1><p>${currentEvent.date} · ${currentEvent.location}</p></div><div class="details-layout"><div><div class="event-art details-art ${artClass(currentEvent.art)}"${coverStyle(currentEvent)}><span class="category">${currentEvent.category}</span></div><h2 style="font-size:30px;margin-bottom:12px">About this event</h2><p class="details-copy">${esc(currentEvent.desc)}</p><div class="details-meta"><div class="meta-box"><small>Date and time</small><strong>${currentEvent.date}</strong></div><div class="meta-box"><small>Venue</small><strong>${currentEvent.venue}</strong></div><div class="meta-box"><small>Location</small><strong>${currentEvent.location}</strong></div><div class="meta-box"><small>Category</small><strong>${currentEvent.category}</strong></div></div></div><aside class="panel-card"><span class="eyebrow">TICKETS</span><h3>${currentEvent.name}</h3><p>Choose your seats to continue with your booking.</p><div class="panel-price">${currentEvent.price===0?'Free':'From '+money(currentEvent.price)}</div><button class="search-button full-button" type="button" id="chooseSeatsBtn">Choose seats</button></aside></div>`;
 // CHANGED by Moses: "Choose seats" opens the real seat page. Guests are sent to sign in first and come back to the seats after.
 document.getElementById('chooseSeatsBtn').addEventListener('click',()=>{const seatsUrl=SEATS_BASE+encodeURIComponent(currentEvent.id);location.href=IS_SIGNED_IN?seatsUrl:'eventhub_signIn.php?next='+encodeURIComponent(seatsUrl);});showPage('details');}

// --- JS: clicking a "View event" button opens its details ---
// CHANGED by Moses: an event now opens its own event page (Public section), which the organiser designs.
// Guests can read it; "Choose seats" there sends them to sign in first.
document.addEventListener('click',e=>{const card=e.target.closest('[data-event-id]');if(card)location.href='../Public/controller_public.php?cmd=Event&id='+encodeURIComponent(card.dataset.eventId);});

// ==============================================================
// JS: SEAT SELECTION
// FUNC renderSeats(): draws an 8x8 seat map (a few seats are marked unavailable)
// ==============================================================
function renderSeats(){if(!currentEvent)return;selectedSeats=[];document.getElementById('seatEventName').textContent=currentEvent.name;const map=document.getElementById('seatMap');map.innerHTML='';
 const unavailable=new Set(['A3','B6','C2','D7','E4','F1','G5','H8']);
 for(let row=0;row<8;row++){for(let col=1;col<=8;col++){const seatId=String.fromCharCode(65+row)+col;const btn=document.createElement('button');btn.type='button';btn.className='seat';btn.textContent=seatId;btn.dataset.seat=seatId;if(unavailable.has(seatId)){btn.classList.add('occupied');btn.disabled=true;btn.setAttribute('aria-label',seatId+' unavailable');}else{btn.setAttribute('aria-label','Select seat '+seatId);btn.addEventListener('click',()=>toggleSeat(seatId,btn));}map.appendChild(btn);}}
 updateSeatSummary();}

// --- FUNC toggleSeat(): select / deselect a seat ---
function toggleSeat(id,btn){if(selectedSeats.includes(id)){selectedSeats=selectedSeats.filter(s=>s!==id);btn.classList.remove('selected');}else{selectedSeats.push(id);btn.classList.add('selected');}updateSeatSummary();}

// --- FUNC updateSeatSummary(): refreshes the seat list, total and Continue button ---
function updateSeatSummary(){document.getElementById('selectedSeatList').textContent=selectedSeats.length?selectedSeats.sort().join(', '):'No seats selected yet.';document.getElementById('seatTotal').textContent=money(selectedSeats.length*(currentEvent?.price||0));document.getElementById('continueCheckout').disabled=!selectedSeats.length;}

// ==============================================================
// JS: CHECKOUT
// Continue button copies the selection into the checkout summary
// ==============================================================
document.getElementById('continueCheckout').addEventListener('click',()=>{if(!selectedSeats.length)return;document.getElementById('checkoutEventName').textContent=currentEvent.name;document.getElementById('checkoutSeatList').textContent='Seats: '+selectedSeats.join(', ');document.getElementById('checkoutTotal').textContent=money(selectedSeats.length*currentEvent.price);showPage('checkout');});

// --- JS: place order - builds the order, saves it to localStorage, shows the confirmation ---
document.getElementById('checkoutForm').addEventListener('submit',e=>{e.preventDefault();if(!currentEvent||!selectedSeats.length)return;const fd=new FormData(e.currentTarget);const order={id:'EH-'+Date.now().toString().slice(-8),eventId:currentEvent.id,eventName:currentEvent.name,category:currentEvent.category,date:currentEvent.date,venue:currentEvent.venue,location:currentEvent.location,art:currentEvent.art,seats:[...selectedSeats],total:selectedSeats.length*currentEvent.price,firstName:fd.get('firstName'),lastName:fd.get('lastName'),email:fd.get('email'),createdAt:new Date().toISOString()};let list=[];try{list=JSON.parse(localStorage.getItem(TICKET_KEY)||'[]');}catch{}list.unshift(order);localStorage.setItem(TICKET_KEY,JSON.stringify(list));currentOrder=order;
 document.getElementById('confirmationSummary').innerHTML=`<div class="order-line"><span>Order number</span><strong>${order.id}</strong></div><div class="order-line"><span>Event</span><strong>${order.eventName}</strong></div><div class="order-line"><span>Date</span><strong>${order.date}</strong></div><div class="order-line"><span>Seats</span><strong>${order.seats.join(', ')}</strong></div><div class="order-total"><span>Total</span><strong>${money(order.total)}</strong></div>`;e.currentTarget.reset();showPage('confirmation');});

// ==============================================================
// JS: MY TICKETS
// FUNC renderTickets(): reads saved orders from localStorage and lists them
// ==============================================================
function renderTickets(){let list=[];try{list=JSON.parse(localStorage.getItem(TICKET_KEY)||'[]');}catch{}const target=document.getElementById('myTickets');if(!list.length){target.innerHTML='<div class="empty-tickets"><h3 style="font:400 25px Gloock,Georgia,serif;color:var(--ink)">No tickets yet</h3><p>Your booked events will appear here.</p><button class="search-button" type="button" data-go="browse">Discover events</button></div>';return;}target.innerHTML=list.map(t=>`<article class="ticket-item"><div class="event-art ${artClass(t.art)}"></div><div><span class="eyebrow">${t.category} · CONFIRMED DEMO ORDER</span><h3>${t.eventName}</h3><p>${t.date} · ${t.venue}</p><p>Seats: ${t.seats.join(', ')} · ${money(t.total)}</p><p>Booked by ${esc(t.firstName)} ${esc(t.lastName)}</p></div><div class="ticket-code">ORDER<br><strong>${t.id}</strong></div></article>`).join('');}

// ==============================================================
// JS: HOME PAGE SEARCH & FILTERS
// Home search form, live filter of the static cards, category links
// ==============================================================
document.getElementById('eventSearch').addEventListener('submit',e=>{e.preventDefault();const keyword=document.getElementById('keyword').value;const category=activeCategory;showPage('browse');document.getElementById('browseKeyword').value=keyword;document.getElementById('browseCategory').value=[...document.getElementById('browseCategory').options].some(o=>o.value===category)?category:'all';document.getElementById('browseLocation').value=document.getElementById('location').value;document.getElementById('browseWhen').value=document.getElementById('when').value;renderBrowse();});

// --- JS: home card references and active category ---
const eventCards=[...document.querySelectorAll('#eventGrid .event-card')],eventGrid=document.getElementById('eventGrid'),emptyState=document.getElementById('emptyState');let activeCategory='All';

// "Get tickets" on a home card is handled by the [data-event-id] click above.

// --- FUNC filterLandingEvents(): shows / hides home cards by keyword and category ---
function filterLandingEvents(){const term=document.getElementById('keyword').value.trim().toLowerCase();let visible=0;eventCards.forEach(card=>{const show=(!term||(card.dataset.search+' '+card.querySelector('.event-title').textContent).toLowerCase().includes(term))&&(activeCategory==='All'||card.dataset.category===activeCategory);card.hidden=!show;if(show)visible++;});emptyState.style.display=visible?'none':'block';eventGrid.style.display=visible?'grid':'none';}

// --- JS: wiring - live keyword filter and "View all" link ---
document.getElementById('keyword').addEventListener('input',filterLandingEvents);document.getElementById('viewAll').addEventListener('click',e=>{e.preventDefault();showPage('browse');});

// --- JS: footer category links (Concerts, Sport, Theatre) open Browse with that category ---
document.querySelectorAll('footer a[data-filter]').forEach(link=>link.addEventListener('click',e=>{e.preventDefault();activeCategory=link.dataset.filter;showPage('browse');document.getElementById('browseCategory').value=[...document.getElementById('browseCategory').options].some(o=>o.value===activeCategory)?activeCategory:'all';renderBrowse();}));

// --- JS: nav links scroll to their section on the home page (CHANGED by Moses; the old Concert/Sport/Theatre links are gone) ---
document.querySelectorAll('a[data-scroll]').forEach(link=>link.addEventListener('click',e=>{e.preventDefault();goHome();setTimeout(()=>{const t=document.getElementById(link.dataset.scroll);if(t)t.scrollIntoView({behavior:'smooth',block:'start'});},60);}));

// ==============================================================
// JS: MOBILE MENU - hamburger toggles the nav
// ==============================================================
document.getElementById('menuToggle').addEventListener('click',()=>{const nav=document.getElementById('mainNav');const open=nav.classList.toggle('open');document.getElementById('menuToggle').setAttribute('aria-expanded',String(open));});
</script>
</body>
</html>
