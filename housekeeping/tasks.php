<?php
require_once __DIR__ . '/../config/config.php';
requireRole('housekeeping');

$uid = (int)$_SESSION['user_id'];
$msg = '';

// ── UPDATE TASK STATUS ────────────────────────────────────────
if (isset($_GET['start'])) {
    $tid = (int)$_GET['start'];
    $conn->query("UPDATE housekeeping_tasks SET status='in_progress' WHERE id=$tid AND assigned_to=$uid");
    header('Location: tasks.php?msg=Task started'); exit;
}

if (isset($_GET['done'])) {
    $tid = (int)$_GET['done'];
    // Get room id
    $t = $conn->query("SELECT room_id FROM housekeeping_tasks WHERE id=$tid AND assigned_to=$uid")->fetch_assoc();
    $conn->query("UPDATE housekeeping_tasks SET status='done', completed_at=NOW() WHERE id=$tid AND assigned_to=$uid");
    if ($t) {
        // Set room back to available if not occupied by another booking
        $occupied = $conn->query("SELECT id FROM bookings WHERE room_id={$t['room_id']} AND status='checked_in' LIMIT 1")->fetch_assoc();
        if (!$occupied) {
            $conn->query("UPDATE rooms SET status='available' WHERE id={$t['room_id']}");
        }
    }
    header('Location: tasks.php?msg=Task marked as done'); exit;
}

if (isset($_GET['msg'])) $msg = $_GET['msg'] . '.';

// Filter
$filter = $_GET['filter'] ?? 'all';
$where  = "WHERE t.assigned_to = $uid";
if ($filter !== 'all') $where .= " AND t.status = '" . $conn->real_escape_string($filter) . "'";

$tasks = $conn->query("
    SELECT t.*, r.room_number, r.floor, r.room_type
    FROM housekeeping_tasks t
    JOIN rooms r ON r.id = t.room_id
    $where
    ORDER BY t.scheduled_date DESC, FIELD(t.priority,'urgent','high','normal','low')");

$pageTitle = 'My Tasks';
require_once __DIR__ . '/../includes/header.php';
?>

<?php if ($msg): ?><div class="alert alert-success"><?= htmlspecialchars($msg) ?></div><?php endif; ?>

<div class="flex-between">
  <div class="d-flex gap-2">
    <?php foreach (['all','pending','in_progress','done'] as $f): ?>
      <a href="?filter=<?= $f ?>" class="btn <?= $filter===$f?'btn-primary':'btn-secondary' ?> btn-sm">
        <?= ucfirst(str_replace('_',' ',$f)) ?>
      </a>
    <?php endforeach; ?>
  </div>
</div>

<div class="card">
  <div class="card-header"><h2>All My Tasks</h2></div>
  <div class="card-body" style="padding:0;">
    <div class="table-wrap">
      <table>
        <thead><tr>
          <th>Room</th><th>Floor</th><th>Type</th><th>Task</th><th>Priority</th><th>Scheduled</th><th>Status</th><th>Actions</th>
        </tr></thead>
        <tbody>
        <?php if ($tasks->num_rows === 0): ?>
          <tr><td colspan="8" style="text-align:center;padding:24px;color:var(--muted);">No tasks found.</td></tr>
        <?php endif; ?>
        <?php while ($t = $tasks->fetch_assoc()): ?>
          <tr>
            <td><strong><?= $t['room_number'] ?></strong></td>
            <td><?= $t['floor'] ?></td>
            <td><?= $t['room_type'] ?></td>
            <td><?= htmlspecialchars($t['task_type']) ?></td>
            <td>
              <span class="badge-status badge-<?= $t['priority']==='urgent'?'maintenance':($t['priority']==='high'?'occupied':'reserved') ?>">
                <?= ucfirst($t['priority']) ?>
              </span>
            </td>
            <td><?= $t['scheduled_date'] ?></td>
            <td>
              <span class="badge-status badge-<?= $t['status'] ?>">
                <?= ucfirst(str_replace('_',' ',$t['status'])) ?>
              </span>
            </td>
            <td>
              <div class="d-flex gap-2">
                <?php if ($t['status'] === 'pending'): ?>
                  <a href="?start=<?= $t['id'] ?>&filter=<?= $filter ?>" class="btn btn-info btn-sm">Start</a>
                <?php elseif ($t['status'] === 'in_progress'): ?>
                  <a href="?done=<?= $t['id'] ?>&filter=<?= $filter ?>" class="btn btn-success btn-sm">Done</a>
                <?php else: ?>
                  <span class="text-muted" style="font-size:.8rem;">
                    ✓ <?= $t['completed_at'] ? date('M j, g:ia', strtotime($t['completed_at'])) : 'Completed' ?>
                  </span>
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
