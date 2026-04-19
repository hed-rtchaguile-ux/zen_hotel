<?php
require_once __DIR__ . '/../config/config.php';
requireRole('admin');

$tasks = $conn->query("
    SELECT t.*, r.room_number, u.full_name assigned_name
    FROM housekeeping_tasks t
    JOIN rooms r ON r.id=t.room_id
    JOIN users u ON u.id=t.assigned_to
    ORDER BY t.scheduled_date DESC, t.priority DESC");

$pageTitle = 'Housekeeping Overview';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="flex-between">
  <div></div>
  <a href="<?= BASE_URL ?>frontdesk/housekeeping_assign.php" class="btn btn-primary">+ Assign Task</a>
</div>

<div class="card">
  <div class="card-header"><h2>All Housekeeping Tasks</h2></div>
  <div class="card-body" style="padding:0;">
    <div class="table-wrap">
      <table>
        <thead><tr>
          <th>Room</th><th>Task</th><th>Assigned To</th><th>Priority</th><th>Date</th><th>Status</th>
        </tr></thead>
        <tbody>
        <?php while($t = $tasks->fetch_assoc()): ?>
          <tr>
            <td><strong><?= $t['room_number'] ?></strong></td>
            <td><?= htmlspecialchars($t['task_type']) ?></td>
            <td><?= htmlspecialchars($t['assigned_name']) ?></td>
            <td><span class="badge-status badge-<?= $t['priority']==='urgent'?'maintenance':($t['priority']==='high'?'occupied':'reserved') ?>"><?= ucfirst($t['priority']) ?></span></td>
            <td><?= $t['scheduled_date'] ?></td>
            <td><span class="badge-status badge-<?= $t['status'] ?>"><?= ucfirst(str_replace('_',' ',$t['status'])) ?></span></td>
          </tr>
        <?php endwhile; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
