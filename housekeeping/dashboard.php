<?php
require_once __DIR__ . '/../config/config.php';
requireRole('housekeeping');

$uid = (int)$_SESSION['user_id'];

$pending    = $conn->query("SELECT COUNT(*) c FROM housekeeping_tasks WHERE assigned_to=$uid AND status='pending'")->fetch_assoc()['c'];
$inProgress = $conn->query("SELECT COUNT(*) c FROM housekeeping_tasks WHERE assigned_to=$uid AND status='in_progress'")->fetch_assoc()['c'];
$done       = $conn->query("SELECT COUNT(*) c FROM housekeeping_tasks WHERE assigned_to=$uid AND status='done' AND DATE(created_at)=CURDATE()")->fetch_assoc()['c'];

// Today's tasks
$todayTasks = $conn->query("
    SELECT t.id, t.task_type, t.priority, t.status, t.notes, t.scheduled_date,
           r.room_number, r.floor
    FROM housekeeping_tasks t
    JOIN rooms r ON r.id = t.room_id
    WHERE t.assigned_to = $uid
      AND t.scheduled_date = CURDATE()
    ORDER BY FIELD(t.priority,'urgent','high','normal','low'), t.status");

$pageTitle = 'My Dashboard';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="stat-grid">
  <div class="stat-card red">
    <div class="stat-label">Pending Tasks</div>
    <div class="stat-value"><?= $pending ?></div>
    <div class="stat-sub">need attention</div>
  </div>
  <div class="stat-card blue">
    <div class="stat-label">In Progress</div>
    <div class="stat-value"><?= $inProgress ?></div>
  </div>
  <div class="stat-card green">
    <div class="stat-label">Completed Today</div>
    <div class="stat-value"><?= $done ?></div>
  </div>
</div>

<div class="card">
  <div class="card-header">
    <h2>Today's Assigned Tasks</h2>
    <a href="tasks.php" class="btn btn-secondary btn-sm">All Tasks</a>
  </div>
  <div class="card-body" style="padding:0;">
    <div class="table-wrap">
      <table>
        <thead><tr>
          <th>Room</th><th>Floor</th><th>Task</th><th>Priority</th><th>Notes</th><th>Status</th><th>Action</th>
        </tr></thead>
        <tbody>
        <?php if ($todayTasks->num_rows === 0): ?>
          <tr><td colspan="7" style="text-align:center;padding:24px;color:var(--muted);">No tasks scheduled for today.</td></tr>
        <?php endif; ?>
        <?php while ($t = $todayTasks->fetch_assoc()): ?>
          <tr>
            <td><strong><?= $t['room_number'] ?></strong></td>
            <td><?= $t['floor'] ?></td>
            <td><?= htmlspecialchars($t['task_type']) ?></td>
            <td>
              <span class="badge-status badge-<?= $t['priority']==='urgent'?'maintenance':($t['priority']==='high'?'occupied':'reserved') ?>">
                <?= ucfirst($t['priority']) ?>
              </span>
            </td>
            <td style="max-width:180px;font-size:.82rem;color:var(--muted);">
              <?= htmlspecialchars($t['notes'] ?: '—') ?>
            </td>
            <td><span class="badge-status badge-<?= $t['status'] ?>"><?= ucfirst(str_replace('_',' ',$t['status'])) ?></span></td>
            <td>
              <div class="d-flex gap-2">
                <?php if ($t['status'] === 'pending'): ?>
                  <a href="tasks.php?start=<?= $t['id'] ?>" class="btn btn-info btn-sm">Start</a>
                <?php elseif ($t['status'] === 'in_progress'): ?>
                  <a href="tasks.php?done=<?= $t['id'] ?>" class="btn btn-success btn-sm">Mark Done</a>
                <?php else: ?>
                  <span class="text-muted" style="font-size:.8rem;">✓ Done</span>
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
