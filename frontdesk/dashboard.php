<?php
require_once __DIR__ . '/../config/config.php';
requireRole('frontdesk');

$available  = $conn->query("SELECT COUNT(*) c FROM rooms WHERE status='available'")->fetch_assoc()['c'];
$occupied   = $conn->query("SELECT COUNT(*) c FROM rooms WHERE status='occupied'")->fetch_assoc()['c'];
$reserved   = $conn->query("SELECT COUNT(*) c FROM rooms WHERE status='reserved'")->fetch_assoc()['c'];
$checkedIn  = $conn->query("SELECT COUNT(*) c FROM bookings WHERE status='checked_in'")->fetch_assoc()['c'];

// Today's check-ins
$todayIn = $conn->query("
    SELECT b.id, g.full_name, r.room_number, b.check_in, b.status
    FROM bookings b JOIN guests g ON g.id=b.guest_id JOIN rooms r ON r.id=b.room_id
    WHERE b.check_in = CURDATE() AND b.status='reserved'
    ORDER BY b.id DESC LIMIT 6");

// Today's check-outs
$todayOut = $conn->query("
    SELECT b.id, g.full_name, r.room_number, b.check_out, b.status
    FROM bookings b JOIN guests g ON g.id=b.guest_id JOIN rooms r ON r.id=b.room_id
    WHERE b.check_out = CURDATE() AND b.status='checked_in'
    ORDER BY b.id DESC LIMIT 6");

$pageTitle = 'Front Desk Dashboard';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="stat-grid">
  <div class="stat-card green">
    <div class="stat-label">Available Rooms</div>
    <div class="stat-value"><?= $available ?></div>
  </div>
  <div class="stat-card red">
    <div class="stat-label">Occupied</div>
    <div class="stat-value"><?= $occupied ?></div>
  </div>
  <div class="stat-card blue">
    <div class="stat-label">Reserved</div>
    <div class="stat-value"><?= $reserved ?></div>
  </div>
  <div class="stat-card accent">
    <div class="stat-label">Checked In Today</div>
    <div class="stat-value"><?= $checkedIn ?></div>
  </div>
</div>

<div style="display:grid;grid-template-columns:1fr 1fr;gap:20px;">

<div class="card">
  <div class="card-header">
    <h2>Today's Expected Check-Ins</h2>
    <a href="checkinout.php" class="btn btn-success btn-sm">Process</a>
  </div>
  <div class="card-body" style="padding:0;">
    <table>
      <thead><tr><th>#</th><th>Guest</th><th>Room</th><th>Action</th></tr></thead>
      <tbody>
      <?php while($b=$todayIn->fetch_assoc()): ?>
        <tr>
          <td><?= $b['id'] ?></td>
          <td><?= htmlspecialchars($b['full_name']) ?></td>
          <td><?= $b['room_number'] ?></td>
          <td><a href="checkinout.php?checkin=<?= $b['id'] ?>" class="btn btn-success btn-sm">Check In</a></td>
        </tr>
      <?php endwhile; ?>
      </tbody>
    </table>
  </div>
</div>

<div class="card">
  <div class="card-header">
    <h2>Today's Expected Check-Outs</h2>
    <a href="checkinout.php" class="btn btn-warning btn-sm">Process</a>
  </div>
  <div class="card-body" style="padding:0;">
    <table>
      <thead><tr><th>#</th><th>Guest</th><th>Room</th><th>Action</th></tr></thead>
      <tbody>
      <?php while($b=$todayOut->fetch_assoc()): ?>
        <tr>
          <td><?= $b['id'] ?></td>
          <td><?= htmlspecialchars($b['full_name']) ?></td>
          <td><?= $b['room_number'] ?></td>
          <td><a href="checkinout.php?checkout=<?= $b['id'] ?>" class="btn btn-warning btn-sm">Check Out</a></td>
        </tr>
      <?php endwhile; ?>
      </tbody>
    </table>
  </div>
</div>

</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
