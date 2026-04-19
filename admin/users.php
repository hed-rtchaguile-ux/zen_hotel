<?php
require_once __DIR__ . '/../config/config.php';
requireRole('admin');

$msg = $err = '';

// ── ADD USER ──────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'add') {
    $full_name = trim($_POST['full_name']);
    $username  = trim($_POST['username']);
    $email     = trim($_POST['email']);
    $password  = $_POST['password'];
    $role      = $_POST['role'];

    if (!$full_name || !$username || !$email || !$password || !$role) {
        $err = 'All fields are required.';
    } else {
        $stmt = $conn->prepare("INSERT INTO users (full_name,username,email,password,role) VALUES (?,?,?,?,?)");
        $stmt->bind_param('sssss', $full_name, $username, $email, $password, $role);
        if ($stmt->execute()) $msg = 'User added successfully.';
        else $err = 'Username or email already exists.';
        $stmt->close();
    }
}

// ── TOGGLE ACTIVE ─────────────────────────────────────────────
if (isset($_GET['toggle'])) {
    $tid = (int)$_GET['toggle'];
    $conn->query("UPDATE users SET is_active = 1 - is_active WHERE id=$tid AND id != {$_SESSION['user_id']}");
    header('Location: users.php?msg=updated'); exit;
}

// ── DELETE ────────────────────────────────────────────────────
if (isset($_GET['delete'])) {
    $did = (int)$_GET['delete'];
    if ($did !== (int)$_SESSION['user_id']) {
        $conn->query("DELETE FROM users WHERE id=$did");
    }
    header('Location: users.php?msg=deleted'); exit;
}

if (isset($_GET['msg'])) $msg = ucfirst($_GET['msg']) . '.';

$users = $conn->query("SELECT * FROM users ORDER BY role, full_name");
$pageTitle = 'Manage Users';
require_once __DIR__ . '/../includes/header.php';
?>

<?php if ($msg): ?><div class="alert alert-success"><?= htmlspecialchars($msg) ?></div><?php endif; ?>
<?php if ($err): ?><div class="alert alert-danger"><?= htmlspecialchars($err) ?></div><?php endif; ?>

<!-- Add User Form -->
<div class="card">
  <div class="card-header"><h2>Add New Staff Account</h2></div>
  <div class="card-body">
    <form method="POST">
      <input type="hidden" name="action" value="add">
      <div class="form-grid">
        <div class="form-group">
          <label>Full Name</label>
          <input type="text" name="full_name" required>
        </div>
        <div class="form-group">
          <label>Username</label>
          <input type="text" name="username" required>
        </div>
        <div class="form-group">
          <label>Email</label>
          <input type="email" name="email" required>
        </div>
        <div class="form-group">
          <label>Password</label>
          <input type="password" name="password" required>
        </div>
        <div class="form-group">
          <label>Role</label>
          <select name="role" required>
            <option value="">-- Select Role --</option>
            <option value="admin">Administrator</option>
            <option value="frontdesk">Front Desk</option>
            <option value="housekeeping">Housekeeping</option>
          </select>
        </div>
        <div class="form-group" style="justify-content:flex-end;flex-direction:row;align-items:flex-end;">
          <button type="submit" class="btn btn-primary">Add User</button>
        </div>
      </div>
    </form>
  </div>
</div>

<!-- Users Table -->
<div class="card">
  <div class="card-header"><h2>All Staff Accounts</h2></div>
  <div class="card-body" style="padding:0;">
    <div class="table-wrap">
      <table>
        <thead><tr>
          <th>Name</th><th>Username</th><th>Email</th><th>Role</th><th>Status</th><th>Actions</th>
        </tr></thead>
        <tbody>
        <?php while($u = $users->fetch_assoc()): ?>
          <tr>
            <td><?= htmlspecialchars($u['full_name']) ?></td>
            <td><?= htmlspecialchars($u['username']) ?></td>
            <td><?= htmlspecialchars($u['email']) ?></td>
            <td><span class="badge-status badge-<?= $u['role'] ?>"><?= ucfirst($u['role']) ?></span></td>
            <td><span class="badge-status <?= $u['is_active'] ? 'badge-available' : 'badge-cancelled' ?>"><?= $u['is_active'] ? 'Active' : 'Inactive' ?></span></td>
            <td>
              <div class="d-flex gap-2">
                <?php if ($u['id'] !== (int)$_SESSION['user_id']): ?>
                  <a href="?toggle=<?= $u['id'] ?>" class="btn btn-warning btn-sm"><?= $u['is_active'] ? 'Deactivate' : 'Activate' ?></a>
                  <a href="?delete=<?= $u['id'] ?>" class="btn btn-danger btn-sm"
                     data-confirm="Delete this user permanently?">Delete</a>
                <?php else: ?>
                  <span class="text-muted" style="font-size:.8rem;">Current user</span>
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
