<?php
require_once __DIR__ . '/../config/config.php';
requireRole('admin');

$bookings = $conn->query("
    SELECT b.*, g.full_name guest_name, r.room_number, r.room_type, u.full_name booked_by_name
    FROM bookings b
    JOIN guests g ON g.id=b.guest_id
    JOIN rooms  r ON r.id=b.room_id
    JOIN users  u ON u.id=b.booked_by
    ORDER BY b.created_at DESC");

$pageTitle = 'All Bookings';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="card">
  <div class="card-header">
    <h2>All Bookings</h2>
    <a href="<?= BASE_URL ?>frontdesk/bookings.php?new=1" class="btn btn-primary btn-sm">+ New Booking</a>
  </div>
  <div class="card-body" style="padding:0;">
    <div class="table-wrap">
      <table>
        <thead><tr>
          <th>#</th><th>Guest</th><th>Room</th><th>Check-In</th><th>Check-Out</th><th>Amount</th><th>Status</th><th>Booked By</th>
        </tr></thead>
        <tbody>
        <?php while($b = $bookings->fetch_assoc()): ?>
          <tr>
            <td><?= $b['id'] ?></td>
            <td><?= htmlspecialchars($b['guest_name']) ?></td>
            <td><?= $b['room_number'] ?> (<?= $b['room_type'] ?>)</td>
            <td><?= $b['check_in'] ?></td>
            <td><?= $b['check_out'] ?></td>
            <td>₱<?= number_format($b['total_amount'],2) ?></td>
            <td><span class="badge-status badge-<?= $b['status'] ?>"><?= ucfirst(str_replace('_',' ',$b['status'])) ?></span></td>
            <td><?= htmlspecialchars($b['booked_by_name']) ?></td>
          </tr>
        <?php endwhile; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
