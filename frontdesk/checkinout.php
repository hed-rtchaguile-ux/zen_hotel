<?php
require_once __DIR__ . '/../config/config.php';
requireRole('frontdesk');

$msg = $err = '';

// ── PROCESS CHECK-IN ──────────────────────────────────────────
if (isset($_GET['checkin'])) {
    $bid = (int)$_GET['checkin'];
    $b   = $conn->query("SELECT * FROM bookings WHERE id=$bid AND status='reserved'")->fetch_assoc();
    if ($b) {
        $conn->query("UPDATE bookings SET status='checked_in' WHERE id=$bid");
        $conn->query("UPDATE rooms SET status='occupied' WHERE id={$b['room_id']}");
        // Notification to housekeeping staff
        $hk = $conn->query("SELECT id FROM users WHERE role='housekeeping' AND is_active=1");
        $room = $conn->query("SELECT room_number FROM rooms WHERE id={$b['room_id']}")->fetch_assoc();
        while ($u = $hk->fetch_assoc()) {
            $rmsg = "Guest checked in to Room {$room['room_number']}.";
            $stmt = $conn->prepare("INSERT INTO notifications (user_id, message) VALUES (?,?)");
            $stmt->bind_param('is', $u['id'], $rmsg);
            $stmt->execute(); $stmt->close();
        }
        $msg = "Guest successfully checked in to Room {$room['room_number']}.";
    } else {
        $err = 'Booking not found or already processed.';
    }
}

// ── PROCESS CHECK-OUT ─────────────────────────────────────────
if (isset($_GET['checkout'])) {
    $bid = (int)$_GET['checkout'];
    $b   = $conn->query("SELECT * FROM bookings WHERE id=$bid AND status='checked_in'")->fetch_assoc();
    if ($b) {
        $conn->query("UPDATE bookings SET status='checked_out' WHERE id=$bid");
        $conn->query("UPDATE rooms SET status='available' WHERE id={$b['room_id']}");
        // Auto-create housekeeping task
        $uid  = $_SESSION['user_id'];
        $date = date('Y-m-d');
        // Assign to first available housekeeping staff
        $hkUser = $conn->query("SELECT id FROM users WHERE role='housekeeping' AND is_active=1 LIMIT 1")->fetch_assoc();
        if ($hkUser) {
            $hkid = $hkUser['id'];
            $type = 'Regular Cleaning';
            $note = 'Post check-out cleaning required.';
            $stmt = $conn->prepare("INSERT INTO housekeeping_tasks (room_id,assigned_to,assigned_by,task_type,notes,scheduled_date) VALUES (?,?,?,?,?,?)");
            $stmt->bind_param('iiisss', $b['room_id'], $hkid, $uid, $type, $note, $date);
            $stmt->execute(); $stmt->close();
            // Notify hk staff
            $rmsg = "New cleaning task assigned for Room ID {$b['room_id']} after guest check-out.";
            $stmt2 = $conn->prepare("INSERT INTO notifications (user_id, message) VALUES (?,?)");
            $stmt2->bind_param('is', $hkid, $rmsg);
            $stmt2->execute(); $stmt2->close();
        }
        $room = $conn->query("SELECT room_number FROM rooms WHERE id={$b['room_id']}")->fetch_assoc();
        $msg  = "Guest checked out from Room {$room['room_number']}. Housekeeping task created.";
    } else {
        $err = 'Booking not found or already processed.';
    }
}

// ── LIST ALL ACTIVE BOOKINGS ──────────────────────────────────
$activeBookings = $conn->query("
    SELECT b.id, b.status, b.check_in, b.check_out, b.total_amount,
           g.full_name guest_name, r.room_number, r.room_type
    FROM bookings b
    JOIN guests g ON g.id = b.guest_id
    JOIN rooms  r ON r.id = b.room_id
    WHERE b.status IN ('reserved','checked_in')
    ORDER BY b.check_in ASC");

if (!$activeBookings) {
    die('Database error: ' . $conn->error);
}

$pageTitle = 'Check-In / Check-Out';
require_once __DIR__ . '/../includes/header.php';
?>

<?php if ($msg): ?><div class="alert alert-success"><?= htmlspecialchars($msg) ?></div><?php endif; ?>
<?php if ($err): ?><div class="alert alert-danger"><?= htmlspecialchars($err) ?></div><?php endif; ?>

<div class="card">
  <div class="card-header">
    <h2>Active Reservations & Checked-In Guests</h2>
    <a href="bookings.php" class="btn btn-primary btn-sm">+ New Booking</a>
  </div>
  <div class="card-body" style="padding:0;">
    <div class="table-wrap">
      <table>
        <thead><tr>
          <th>#</th>
          <th>Guest</th>
          <th>Room</th>
          <th>Check-In</th>
          <th>Check-Out</th>
          <th>Amount</th>
          <th>Status</th>
          <th>Action</th>
        </tr></thead>
        <tbody>
        <?php if ($activeBookings->num_rows === 0): ?>
          <tr><td colspan="8" style="text-align:center;padding:24px;color:var(--muted);">No active reservations.</td></tr>
        <?php endif; ?>
        <?php while ($b = $activeBookings->fetch_assoc()): ?>
          <tr>
            <td><?= $b['id'] ?></td>
            <td><strong><?= htmlspecialchars($b['guest_name']) ?></strong></td>
            <td><?= $b['room_number'] ?> <span class="text-muted">(<?= $b['room_type'] ?>)</span></td>
            <td><?= $b['check_in'] ?></td>
            <td><?= $b['check_out'] ?></td>
            <td>₱<?= number_format($b['total_amount'], 2) ?></td>
            <td>
              <span class="badge-status badge-<?= $b['status'] ?>">
                <?= ucfirst(str_replace('_', ' ', $b['status'])) ?>
              </span>
            </td>
            <td>
              <div class="d-flex gap-2">
                <?php if ($b['status'] === 'reserved'): ?>
                  <a href="?checkin=<?= $b['id'] ?>"
                     class="btn btn-success btn-sm"
                     data-confirm="Confirm check-in for <?= htmlspecialchars($b['guest_name']) ?>?">
                    ✓ Check In
                  </a>
                <?php elseif ($b['status'] === 'checked_in'): ?>
                  <a href="?checkout=<?= $b['id'] ?>"
                     class="btn btn-warning btn-sm"
                     data-confirm="Confirm check-out for <?= htmlspecialchars($b['guest_name']) ?>?">
                    ✓ Check Out
                  </a>
                <?php endif; ?>
              </div>
            </td>
          </tr>
        <?php endwhile; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
