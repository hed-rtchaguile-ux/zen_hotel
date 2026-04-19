<?php
require_once __DIR__ . '/../config/config.php';
requireRole('admin');

$msg = $err = '';

// ── ADD ROOM ──────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'add') {
    $rn   = trim($_POST['room_number']);
    $type = $_POST['room_type'];
    $floor= (int)$_POST['floor'];
    $cap  = (int)$_POST['capacity'];
    $rate = (float)$_POST['rate'];
    $desc = trim($_POST['description']);
    if (!$rn || !$type || !$floor || !$rate) { $err = 'Fill in all required fields.'; }
    else {
        $stmt = $conn->prepare("INSERT INTO rooms (room_number,room_type,floor,capacity,rate,description) VALUES (?,?,?,?,?,?)");
        $stmt->bind_param('ssiids', $rn,$type,$floor,$cap,$rate,$desc);
        if ($stmt->execute()) $msg = 'Room added.';
        else $err = 'Room number already exists.';
        $stmt->close();
    }
}

// ── UPDATE STATUS ─────────────────────────────────────────────
if (isset($_GET['status']) && isset($_GET['id'])) {
    $sid = (int)$_GET['id'];
    $st  = $conn->real_escape_string($_GET['status']);
    $conn->query("UPDATE rooms SET status='$st' WHERE id=$sid");
    header('Location: rooms.php?msg=Status updated'); exit;
}

// ── DELETE ROOM ───────────────────────────────────────────────
if (isset($_GET['delete'])) {
    $conn->query("DELETE FROM rooms WHERE id=".(int)$_GET['delete']);
    header('Location: rooms.php?msg=Room deleted'); exit;
}

if (isset($_GET['msg'])) $msg = $_GET['msg'] . '.';

$rooms = $conn->query("SELECT * FROM rooms ORDER BY floor, room_number");
$pageTitle = 'Room Management';
require_once __DIR__ . '/../includes/header.php';
?>

<?php if ($msg): ?><div class="alert alert-success"><?= htmlspecialchars($msg) ?></div><?php endif; ?>
<?php if ($err): ?><div class="alert alert-danger"><?= htmlspecialchars($err) ?></div><?php endif; ?>

<!-- Add Room -->
<div class="card">
  <div class="card-header"><h2>Add New Room</h2></div>
  <div class="card-body">
    <form method="POST">
      <input type="hidden" name="action" value="add">
      <div class="form-grid cols-3">
        <div class="form-group">
          <label>Room Number *</label>
          <input type="text" name="room_number" placeholder="e.g. 301" required>
        </div>
        <div class="form-group">
          <label>Type *</label>
          <select name="room_type" required>
            <option value="">-- Type --</option>
            <option>Standard</option><option>Deluxe</option>
            <option>Suite</option><option>Family</option>
          </select>
        </div>
        <div class="form-group">
          <label>Floor *</label>
          <input type="number" name="floor" min="1" max="20" required>
        </div>
        <div class="form-group">
          <label>Capacity</label>
          <input type="number" name="capacity" value="2" min="1" max="10">
        </div>
        <div class="form-group">
          <label>Rate (₱/night) *</label>
          <input type="number" name="rate" step="0.01" min="0" required>
        </div>
        <div class="form-group" style="justify-content:flex-end;flex-direction:row;align-items:flex-end;">
          <button type="submit" class="btn btn-primary">Add Room</button>
        </div>
        <div class="form-group span-3">
          <label>Description</label>
          <textarea name="description" rows="2"></textarea>
        </div>
      </div>
    </form>
  </div>
</div>

<!-- Rooms Table -->
<div class="card">
  <div class="card-header"><h2>All Rooms</h2></div>
  <div class="card-body" style="padding:0;">
    <div class="table-wrap">
      <table>
        <thead><tr>
          <th>Room</th><th>Type</th><th>Floor</th><th>Capacity</th><th>Rate</th><th>Status</th><th>Actions</th>
        </tr></thead>
        <tbody>
        <?php while($r = $rooms->fetch_assoc()): ?>
          <tr>
            <td><strong><?= $r['room_number'] ?></strong></td>
            <td><?= $r['room_type'] ?></td>
            <td><?= $r['floor'] ?></td>
            <td><?= $r['capacity'] ?> pax</td>
            <td>₱<?= number_format($r['rate'],2) ?></td>
            <td><span class="badge-status badge-<?= $r['status'] ?>"><?= ucfirst($r['status']) ?></span></td>
            <td>
              <div class="d-flex gap-2" style="flex-wrap:wrap;">
                <select onchange="location='?status='+this.value+'&id=<?= $r['id'] ?>'" style="font-size:.78rem;padding:4px 8px;width:auto;">
                  <option value="">Change Status</option>
                  <option value="available">Available</option>
                  <option value="reserved">Reserved</option>
                  <option value="occupied">Occupied</option>
                  <option value="maintenance">Maintenance</option>
                </select>
                <a href="?delete=<?= $r['id'] ?>" class="btn btn-danger btn-sm" data-confirm="Delete room <?= $r['room_number'] ?>?">Delete</a>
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
