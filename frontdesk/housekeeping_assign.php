<?php
require_once __DIR__ . '/../config/config.php';
requireRole('frontdesk');

$msg = $err = '';

// ── ASSIGN TASK ───────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $room_id    = (int)$_POST['room_id'];
    $assigned   = (int)$_POST['assigned_to'];
    $task_type  = $_POST['task_type'];
    $priority   = $_POST['priority'];
    $notes      = trim($_POST['notes']);
    $sched_date = $_POST['scheduled_date'];
    $by         = (int)$_SESSION['user_id'];

    if (!$room_id || !$assigned || !$task_type || !$sched_date) {
        $err = 'Please fill in all required fields.';
    } else {
        $stmt = $conn->prepare(
            "INSERT INTO housekeeping_tasks (room_id,assigned_to,assigned_by,task_type,priority,notes,scheduled_date)
             VALUES (?,?,?,?,?,?,?)"
        );
        $stmt->bind_param('iiissss', $room_id, $assigned, $by, $task_type, $priority, $notes, $sched_date);
        if ($stmt->execute()) {
            // Notify assigned staff
            $rmsg = "You have a new housekeeping task assigned for " . $sched_date . ".";
            $stmt2 = $conn->prepare("INSERT INTO notifications (user_id, message) VALUES (?,?)");
            $stmt2->bind_param('is', $assigned, $rmsg);
            $stmt2->execute();
            $stmt2->close();
            $msg = 'Task assigned successfully.';
        } else {
            $err = 'Failed to assign task.';
        }
        $stmt->close();
    }
}

$rooms   = $conn->query("SELECT id, room_number, room_type, status FROM rooms ORDER BY room_number");
$hkStaff = $conn->query("SELECT id, full_name FROM users WHERE role='housekeeping' AND is_active=1 ORDER BY full_name");

$pageTitle = 'Assign Housekeeping Task';
require_once __DIR__ . '/../includes/header.php';
?>

<?php if ($msg): ?><div class="alert alert-success"><?= htmlspecialchars($msg) ?></div><?php endif; ?>
<?php if ($err): ?><div class="alert alert-danger"><?= htmlspecialchars($err) ?></div><?php endif; ?>

<div class="card">
  <div class="card-header"><h2>New Housekeeping Task</h2></div>
  <div class="card-body">
    <form method="POST">
      <div class="form-grid">
        <div class="form-group">
          <label>Room *</label>
          <select name="room_id" required>
            <option value="">-- Select Room --</option>
            <?php while ($r = $rooms->fetch_assoc()): ?>
              <option value="<?= $r['id'] ?>">
                Room <?= $r['room_number'] ?> (<?= $r['room_type'] ?>) — <?= ucfirst($r['status']) ?>
              </option>
            <?php endwhile; ?>
          </select>
        </div>

        <div class="form-group">
          <label>Assign To *</label>
          <select name="assigned_to" required>
            <option value="">-- Select Staff --</option>
            <?php while ($s = $hkStaff->fetch_assoc()): ?>
              <option value="<?= $s['id'] ?>"><?= htmlspecialchars($s['full_name']) ?></option>
            <?php endwhile; ?>
          </select>
        </div>

        <div class="form-group">
          <label>Task Type *</label>
          <select name="task_type" required>
            <option>Regular Cleaning</option>
            <option>Deep Cleaning</option>
            <option>Turndown</option>
            <option>Inspection</option>
            <option>Maintenance Report</option>
          </select>
        </div>

        <div class="form-group">
          <label>Priority</label>
          <select name="priority">
            <option value="low">Low</option>
            <option value="normal" selected>Normal</option>
            <option value="high">High</option>
            <option value="urgent">Urgent</option>
          </select>
        </div>

        <div class="form-group">
          <label>Scheduled Date *</label>
          <input type="date" name="scheduled_date" value="<?= date('Y-m-d') ?>" required>
        </div>

        <div class="form-group">
          <!-- spacer -->
        </div>

        <div class="form-group span-2">
          <label>Notes / Instructions</label>
          <textarea name="notes" rows="3" placeholder="Add any specific cleaning instructions…"></textarea>
        </div>

        <div class="form-group span-2" style="flex-direction:row;justify-content:flex-end;">
          <button type="submit" class="btn btn-primary">Assign Task</button>
        </div>
      </div>
    </form>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
