<?php
// includes/header.php
// Usage: include at top of every page AFTER setting $pageTitle
$pageTitle = $pageTitle ?? 'Zen Hotel';
$notifCount = unreadCount($conn);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= htmlspecialchars($pageTitle) ?> — <?= HOTEL_NAME ?></title>
  <link rel="stylesheet" href="<?= BASE_URL ?>assets/css/style.css">
  <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;600&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
</head>
<body>
<div class="layout">
  <!-- SIDEBAR -->
  <aside class="sidebar">
    <div class="sidebar-brand">
      <span class="brand-icon">✦</span>
      <span class="brand-name">Zen Hotel</span>
    </div>
    <nav class="sidebar-nav">
<?php
$role = $_SESSION['role'] ?? '';
$base = BASE_URL;

$adminLinks = [
  ['icon'=>'⊞','label'=>'Dashboard',          'href'=>"{$base}admin/dashboard.php"],
  ['icon'=>'⊞','label'=>'Manage Users',      'href'=>"{$base}admin/users.php"],
  ['icon'=>'⊟','label'=>'Room Overview',     'href'=>"{$base}admin/rooms.php"],
  ['icon'=>'◈','label'=>'All Bookings',      'href'=>"{$base}admin/bookings.php"],
  ['icon'=>'◉','label'=>'Housekeeping',      'href'=>"{$base}admin/housekeeping.php"],
  ['icon'=>'⊞','label'=>'Frontdesk Dashboard','href'=>"{$base}frontdesk/dashboard.php"],
  ['icon'=>'⊟','label'=>'Frontdesk Rooms',    'href'=>"{$base}frontdesk/rooms.php"],
  ['icon'=>'◈','label'=>'Frontdesk Bookings', 'href'=>"{$base}frontdesk/bookings.php"],
  ['icon'=>'✦','label'=>'Frontdesk Guests',   'href'=>"{$base}frontdesk/guests.php"],
  ['icon'=>'◉','label'=>'Check-In/Out',      'href'=>"{$base}frontdesk/checkinout.php"],
  ['icon'=>'◉','label'=>'Assign HK Tasks',    'href'=>"{$base}frontdesk/housekeeping_assign.php"],
  ['icon'=>'⊞','label'=>'HK Dashboard',       'href'=>"{$base}housekeeping/dashboard.php"],
  ['icon'=>'◉','label'=>'HK My Tasks',        'href'=>"{$base}housekeeping/tasks.php"],
  ['icon'=>'⊟','label'=>'HK Room Status',     'href'=>"{$base}housekeeping/rooms.php"],
];
$frontLinks = [
  ['icon'=>'⊞','label'=>'Dashboard',    'href'=>"{$base}frontdesk/dashboard.php"],
  ['icon'=>'⊟','label'=>'Rooms',        'href'=>"{$base}frontdesk/rooms.php"],
  ['icon'=>'◈','label'=>'Bookings',     'href'=>"{$base}frontdesk/bookings.php"],
  ['icon'=>'✦','label'=>'Guests',       'href'=>"{$base}frontdesk/guests.php"],
  ['icon'=>'◉','label'=>'Check-In/Out', 'href'=>"{$base}frontdesk/checkinout.php"],
  ['icon'=>'◉','label'=>'HK Tasks',     'href'=>"{$base}frontdesk/housekeeping_assign.php"],
];
$hkLinks = [
  ['icon'=>'⊞','label'=>'Dashboard',   'href'=>"{$base}housekeeping/dashboard.php"],
  ['icon'=>'◉','label'=>'My Tasks',    'href'=>"{$base}housekeeping/tasks.php"],
  ['icon'=>'⊟','label'=>'Room Status', 'href'=>"{$base}housekeeping/rooms.php"],
];

$links = match($role) {
    'admin'        => $adminLinks,
    'frontdesk'    => $frontLinks,
    'housekeeping' => $hkLinks,
    default        => []
};

$current = $_SERVER['REQUEST_URI'];
foreach ($links as $l):
    $active = str_contains($current, basename($l['href'])) ? 'active' : '';
?>
      <a href="<?= $l['href'] ?>" class="nav-link <?= $active ?>">
        <span class="nav-icon"><?= $l['icon'] ?></span>
        <span><?= $l['label'] ?></span>
      </a>
<?php endforeach; ?>
    </nav>
    <div class="sidebar-footer">
      <div class="user-chip">
        <div class="user-avatar"><?= strtoupper(substr($_SESSION['full_name']??'?',0,1)) ?></div>
        <div>
          <div class="user-name"><?= htmlspecialchars($_SESSION['full_name']??'') ?></div>
          <div class="user-role"><?= ucfirst($role) ?></div>
        </div>
      </div>
      <a href="<?= $base ?>auth/logout.php" class="btn-logout">Sign Out</a>
    </div>
  </aside>

  <!-- MAIN -->
  <main class="main-content">
    <header class="topbar">
      <h1 class="page-title"><?= htmlspecialchars($pageTitle) ?></h1>
      <div class="topbar-right">
        <a href="<?= $base ?>notifications.php" class="notif-btn">
          🔔<?php if($notifCount>0): ?><span class="badge"><?= $notifCount ?></span><?php endif; ?>
        </a>
      </div>
    </header>
    <div class="content-body">
