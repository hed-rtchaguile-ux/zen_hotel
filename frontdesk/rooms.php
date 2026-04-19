<?php
require_once __DIR__ . '/../config/config.php';
requireRole('frontdesk');

// Quick status update
if (isset($_GET['status']) && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $st = $conn->real_escape_string($_GET['status']);
    $conn->query("UPDATE rooms SET status='$st' WHERE id=$id");
    header('Location: rooms.php?msg=Status updated'); exit;
}

$msg = isset($_GET['msg']) ? $_GET['msg'].'.' : '';

// Filter
$filter = $_GET['filter'] ?? 'all';
$where  = $filter !== 'all' ? "WHERE status='".($conn->real_escape_string($filter))."'" : '';
$rooms  = $conn->query("SELECT * FROM rooms $where ORDER BY floor, room_number");

$pageTitle = 'Rooms';
require_once __DIR__ . '/../includes/header.php';
?>

<?php if ($msg): ?><div class="alert alert-success"><?= htmlspecialchars($msg) ?></div><?php endif; ?>

<div class="flex-between">
  <div class="d-flex gap-2">
    <?php foreach(['all','available','reserved','occupied','maintenance'] as $f): ?>
      <a href="?filter=<?= $f ?>" class="btn <?= $filter===$f?'btn-primary':'btn-secondary' ?> btn-sm"><?= ucfirst($f) ?></a>
    <?php endforeach; ?>
  </div>
</div>

<div class="card">
  <div class="card-header"><h2>Room List</h2></div>
  <div class="card-body" style="padding:0;">
    <div class="table-wrap">
      <table>
        <thead><tr>
          <th>Room</th><th>Type</th><th>Floor</th><th>Capacity</th><th>Rate/Night</th><th>Status</th><th>Change Status</th>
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
              <select onchange="location='?status='+this.value+'&id=<?= $r['id'] ?>&filter=<?= $filter ?>'" style="font-size:.78rem;padding:4px 8px;width:auto;">
                <option value="">-- Change --</option>
                <option value="available">Available</option>
                <option value="reserved">Reserved</option>
                <option value="occupied">Occupied</option>
                <option value="maintenance">Maintenance</option>
              </select>
            </td>
          </tr>
        <?php endwhile; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
