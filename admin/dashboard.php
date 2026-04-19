<?php
require_once __DIR__ . '/../config/config.php';
requireRole('admin');

// Stats
$totalRooms   = $conn->query("SELECT COUNT(*) c FROM rooms")->fetch_assoc()['c'];
$available    = $conn->query("SELECT COUNT(*) c FROM rooms WHERE status='available'")->fetch_assoc()['c'];
$occupied     = $conn->query("SELECT COUNT(*) c FROM rooms WHERE status='occupied'")->fetch_assoc()['c'];
$maintenance  = $conn->query("SELECT COUNT(*) c FROM rooms WHERE status='maintenance'")->fetch_assoc()['c'];
$totalBookings= $conn->query("SELECT COUNT(*) c FROM bookings WHERE status='checked_in'")->fetch_assoc()['c'];
$pendingTasks = $conn->query("SELECT COUNT(*) c FROM housekeeping_tasks WHERE status='pending'")->fetch_assoc()['c'];
$totalGuests  = $conn->query("SELECT COUNT(*) c FROM guests")->fetch_assoc()['c'];
$totalUsers   = $conn->query("SELECT COUNT(*) c FROM users WHERE is_active=1")->fetch_assoc()['c'];

// Recent bookings
$recentBookings = $conn->query("
    SELECT b.id, g.full_name, r.room_number, r.room_type, b.check_in, b.check_out, b.status
    FROM bookings b
    JOIN guests g ON g.id=b.guest_id
    JOIN rooms  r ON r.id=b.room_id
    ORDER BY b.created_at DESC LIMIT 8");

$pageTitle = 'Dashboard';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="stat-grid">
  <div class="stat-card accent">
    <div class="stat-label">Total Rooms</div>
    <div class="stat-value"><?= $totalRooms ?></div>
    <div class="stat-sub"><?= $maintenance ?> under maintenance</div>
  </div>
  <div class="stat-card green">
    <div class="stat-label">Available</div>
    <div class="stat-value"><?= $available ?></div>
    <div class="stat-sub">rooms ready</div>
  </div>
  <div class="stat-card red">
    <div class="stat-label">Occupied</div>
    <div class="stat-value"><?= $occupied ?></div>
    <div class="stat-sub">rooms in use</div>
  </div>
  <div class="stat-card blue">
    <div class="stat-label">Active Guests</div>
    <div class="stat-value"><?= $totalBookings ?></div>
    <div class="stat-sub">checked in</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Pending Tasks</div>
    <div class="stat-value"><?= $pendingTasks ?></div>
    <div class="stat-sub">housekeeping</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Total Guests</div>
    <div class="stat-value"><?= $totalGuests ?></div>
    <div class="stat-sub">in system</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Active Staff</div>
    <div class="stat-value"><?= $totalUsers ?></div>
    <div class="stat-sub">accounts</div>
  </div>
</div>

<div class="card">
  <div class="card-header">
    <h2>Recent Bookings</h2>
    <a href="<?= BASE_URL ?>admin/bookings.php" class="btn btn-secondary btn-sm">View All</a>
  </div>
  <div class="card-body" style="padding:0;">
    <div class="table-wrap">
      <table>
        <thead><tr>
          <th>#</th><th>Guest</th><th>Room</th><th>Check-In</th><th>Check-Out</th><th>Status</th>
        </tr></thead>
        <tbody>
        <?php while($b = $recentBookings->fetch_assoc()): ?>
          <tr>
            <td><?= $b['id'] ?></td>
            <td><?= htmlspecialchars($b['full_name']) ?></td>
            <td><?= $b['room_number'] ?> <span class="text-muted">(<?= $b['room_type'] ?>)</span></td>
            <td><?= $b['check_in'] ?></td>
            <td><?= $b['check_out'] ?></td>
            <td><span class="badge-status badge-<?= $b['status'] ?>"><?= ucfirst(str_replace('_',' ',$b['status'])) ?></span></td>
          </tr>
        <?php endwhile; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
