<?php
require_once __DIR__ . '/../config/config.php';
requireRole('frontdesk');

$msg = $err = '';

// ── CREATE BOOKING ────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'book') {
    $gid      = (int)$_POST['guest_id'];
    $rid      = (int)$_POST['room_id'];
    $cin      = $_POST['check_in'];
    $cout     = $_POST['check_out'];
    $adults   = (int)$_POST['adults'];
    $children = (int)$_POST['children'];
    $special  = trim($_POST['special_request']);

    if (!$gid || !$rid || !$cin || !$cout) { $err = 'All required fields must be filled.'; }
    elseif ($cout <= $cin)                  { $err = 'Check-out must be after check-in.'; }
    else {
        // Calculate amount
        $rate = $conn->query("SELECT rate FROM rooms WHERE id=$rid")->fetch_assoc()['rate'];
        $nights = (strtotime($cout) - strtotime($cin)) / 86400;
        $amount  = $rate * $nights;

        $uid  = $_SESSION['user_id'];
        $stmt = $conn->prepare("INSERT INTO bookings (guest_id,room_id,check_in,check_out,adults,children,total_amount,special_request,booked_by) VALUES (?,?,?,?,?,?,?,?,?)");
        $stmt->bind_param('iissiidsi', $gid,$rid,$cin,$cout,$adults,$children,$amount,$special,$uid);
        if ($stmt->execute()) {
            // Mark room reserved
            $conn->query("UPDATE rooms SET status='reserved' WHERE id=$rid");
            $msg = 'Booking created successfully. Amount: ₱'.number_format($amount,2);
        } else { $err = 'Failed to create booking.'; }
        $stmt->close();
    }
}

// ── CANCEL BOOKING ────────────────────────────────────────────
if (isset($_GET['cancel'])) {
    $bid = (int)$_GET['cancel'];
    $r   = $conn->query("SELECT room_id FROM bookings WHERE id=$bid")->fetch_assoc();
    $conn->query("UPDATE bookings SET status='cancelled' WHERE id=$bid");
    if ($r) $conn->query("UPDATE rooms SET status='available' WHERE id=".$r['room_id']);
    header('Location: bookings.php?msg=Booking cancelled'); exit;
}

if (isset($_GET['msg'])) $msg = $_GET['msg'].'.';

$guests  = $conn->query("SELECT id, full_name FROM guests ORDER BY full_name");
$avRooms = $conn->query("SELECT id, room_number, room_type, rate FROM rooms WHERE status='available' ORDER BY room_number");
$bookings= $conn->query("
    SELECT b.*, g.full_name guest_name, r.room_number, r.room_type
    FROM bookings b
    JOIN guests g ON g.id=b.guest_id
    JOIN rooms  r ON r.id=b.room_id
    ORDER BY b.created_at DESC LIMIT 30");

// Pre-select guest if coming from guests page
$preGuest = (int)($_GET['guest_id'] ?? 0);

$pageTitle = 'Bookings';
require_once __DIR__ . '/../includes/header.php';
?>

<?php if ($msg): ?><div class="alert alert-success"><?= htmlspecialchars($msg) ?></div><?php endif; ?>
<?php if ($err): ?><div class="alert alert-danger"><?= htmlspecialchars($err) ?></div><?php endif; ?>

<!-- New Booking Form -->
<div class="card">
  <div class="card-header"><h2>New Booking</h2></div>
  <div class="card-body">
    <form method="POST">
      <input type="hidden" name="action" value="book">
      <div class="form-grid cols-3">
        <div class="form-group">
          <label>Guest *</label>
          <select name="guest_id" required>
            <option value="">-- Select Guest --</option>
            <?php $guests->data_seek(0); while($g=$guests->fetch_assoc()): ?>
              <option value="<?= $g['id'] ?>" <?= $g['id']===$preGuest?'selected':'' ?>><?= htmlspecialchars($g['full_name']) ?></option>
            <?php endwhile; ?>
          </select>
        </div>
        <div class="form-group">
          <label>Room (Available) *</label>
          <select name="room_id" required>
            <option value="">-- Select Room --</option>
            <?php while($r=$avRooms->fetch_assoc()): ?>
              <option value="<?= $r['id'] ?>"><?= $r['room_number'] ?> — <?= $r['room_type'] ?> (₱<?= number_format($r['rate'],2) ?>/night)</option>
            <?php endwhile; ?>
          </select>
        </div>
        <div class="form-group">
          <label>Adults *</label>
          <input type="number" name="adults" value="1" min="1" max="10" required>
        </div>
        <div class="form-group">
          <label>Check-In Date *</label>
          <input type="date" name="check_in" value="<?= date('Y-m-d') ?>" required>
        </div>
        <div class="form-group">
          <label>Check-Out Date *</label>
          <input type="date" name="check_out" value="<?= date('Y-m-d', strtotime('+1 day')) ?>" required>
        </div>
        <div class="form-group">
          <label>Children</label>
          <input type="number" name="children" value="0" min="0" max="10">
        </div>
        <div class="form-group span-3">
          <label>Special Request</label>
          <textarea name="special_request" rows="2" placeholder="e.g. extra pillows, high floor…"></textarea>
        </div>
        <div class="form-group span-3" style="justify-content:flex-end;flex-direction:row;">
          <button type="submit" class="btn btn-primary">Confirm Booking</button>
        </div>
      </div>
    </form>
  </div>
</div>

<!-- Bookings Table -->
<div class="card">
  <div class="card-header"><h2>Recent Bookings</h2></div>
  <div class="card-body" style="padding:0;">
    <div class="table-wrap">
      <table>
        <thead><tr>
          <th>#</th><th>Guest</th><th>Room</th><th>Check-In</th><th>Check-Out</th><th>Amount</th><th>Status</th><th>Actions</th>
        </tr></thead>
        <tbody>
        <?php while($b=$bookings->fetch_assoc()): ?>
          <tr>
            <td><?= $b['id'] ?></td>
            <td><?= htmlspecialchars($b['guest_name']) ?></td>
            <td><?= $b['room_number'] ?> (<?= $b['room_type'] ?>)</td>
            <td><?= $b['check_in'] ?></td>
            <td><?= $b['check_out'] ?></td>
            <td>₱<?= number_format($b['total_amount'],2) ?></td>
            <td><span class="badge-status badge-<?= $b['status'] ?>"><?= ucfirst(str_replace('_',' ',$b['status'])) ?></span></td>
            <td>
              <?php if($b['status']==='reserved'): ?>
                <a href="checkinout.php?checkin=<?= $b['id'] ?>" class="btn btn-success btn-sm">Check In</a>
                <a href="?cancel=<?= $b['id'] ?>" class="btn btn-danger btn-sm" data-confirm="Cancel this booking?">Cancel</a>
              <?php elseif($b['status']==='checked_in'): ?>
                <a href="checkinout.php?checkout=<?= $b['id'] ?>" class="btn btn-warning btn-sm">Check Out</a>
              <?php endif; ?>
            </td>
          </tr>
        <?php endwhile; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
