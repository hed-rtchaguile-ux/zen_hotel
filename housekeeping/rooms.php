<?php
require_once __DIR__ . '/../config/config.php';
requireRole('housekeeping');

$rooms = $conn->query("SELECT * FROM rooms ORDER BY floor, room_number");

$pageTitle = 'Room Status';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="card">
  <div class="card-header"><h2>Room Status Overview</h2></div>
  <div class="card-body" style="padding:0;">
    <div class="table-wrap">
      <table>
        <thead><tr>
          <th>Room</th><th>Type</th><th>Floor</th><th>Capacity</th><th>Status</th>
        </tr></thead>
        <tbody>
        <?php while ($r = $rooms->fetch_assoc()): ?>
          <tr>
            <td><strong><?= $r['room_number'] ?></strong></td>
            <td><?= $r['room_type'] ?></td>
            <td><?= $r['floor'] ?></td>
            <td><?= $r['capacity'] ?> pax</td>
            <td><span class="badge-status badge-<?= $r['status'] ?>"><?= ucfirst($r['status']) ?></span></td>
          </tr>
        <?php endwhile; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
