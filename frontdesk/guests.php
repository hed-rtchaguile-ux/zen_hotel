<?php
require_once __DIR__ . '/../config/config.php';
requireRole('frontdesk');

$msg = $err = '';

// ── ADD GUEST ─────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'add') {
    $name    = trim($_POST['full_name']);
    $email   = trim($_POST['email']);
    $phone   = trim($_POST['phone']);
    $id_type = $_POST['id_type'];
    $id_num  = trim($_POST['id_number']);
    $addr    = trim($_POST['address']);
    if (!$name || !$id_num) { $err = 'Full name and ID number are required.'; }
    else {
        $stmt = $conn->prepare("INSERT INTO guests (full_name,email,phone,id_type,id_number,address) VALUES (?,?,?,?,?,?)");
        $stmt->bind_param('ssssss', $name,$email,$phone,$id_type,$id_num,$addr);
        $stmt->execute() ? $msg = 'Guest record added.' : ($err = 'Error adding guest.');
        $stmt->close();
    }
}

// ── DELETE GUEST ──────────────────────────────────────────────
if (isset($_GET['delete'])) {
    $conn->query("DELETE FROM guests WHERE id=".(int)$_GET['delete']);
    header('Location: guests.php?msg=deleted'); exit;
}

if (isset($_GET['msg'])) $msg = ucfirst($_GET['msg']) . '.';

$search  = trim($_GET['q'] ?? '');
$where   = $search ? "WHERE full_name LIKE '%".($conn->real_escape_string($search))."%' OR id_number LIKE '%".($conn->real_escape_string($search))."%'" : '';
$guests  = $conn->query("SELECT * FROM guests $where ORDER BY full_name");

$pageTitle = 'Guest Records';
require_once __DIR__ . '/../includes/header.php';
?>

<?php if ($msg): ?><div class="alert alert-success"><?= htmlspecialchars($msg) ?></div><?php endif; ?>
<?php if ($err): ?><div class="alert alert-danger"><?= htmlspecialchars($err) ?></div><?php endif; ?>

<!-- Add Guest -->
<div class="card">
  <div class="card-header"><h2>Add Guest</h2></div>
  <div class="card-body">
    <form method="POST">
      <input type="hidden" name="action" value="add">
      <div class="form-grid cols-3">
        <div class="form-group span-3">
          <label>Full Name *</label>
          <input type="text" name="full_name" required>
        </div>
        <div class="form-group">
          <label>Email</label>
          <input type="email" name="email">
        </div>
        <div class="form-group">
          <label>Phone</label>
          <input type="tel" name="phone">
        </div>
        <div class="form-group">
          <label>ID Type</label>
          <select name="id_type">
            <option>National ID</option>
            <option>Passport</option>
            <option>Driver License</option>
            <option>Other</option>
          </select>
        </div>
        <div class="form-group">
          <label>ID Number *</label>
          <input type="text" name="id_number" required>
        </div>
        <div class="form-group span-2">
          <label>Address</label>
          <input type="text" name="address">
        </div>
        <div class="form-group" style="justify-content:flex-end;flex-direction:row;align-items:flex-end;">
          <button type="submit" class="btn btn-primary">Save Guest</button>
        </div>
      </div>
    </form>
  </div>
</div>

<!-- Search + List -->
<div class="card">
  <div class="card-header">
    <h2>Guest List</h2>
    <form method="GET" style="display:flex;gap:8px;">
      <input type="text" name="q" value="<?= htmlspecialchars($search) ?>" placeholder="Search by name or ID…" style="width:220px;">
      <button type="submit" class="btn btn-secondary btn-sm">Search</button>
      <?php if($search): ?><a href="guests.php" class="btn btn-secondary btn-sm">Clear</a><?php endif; ?>
    </form>
  </div>
  <div class="card-body" style="padding:0;">
    <div class="table-wrap">
      <table>
        <thead><tr>
          <th>Name</th><th>Email</th><th>Phone</th><th>ID Type</th><th>ID Number</th><th>Actions</th>
        </tr></thead>
        <tbody>
        <?php while($g=$guests->fetch_assoc()): ?>
          <tr>
            <td><?= htmlspecialchars($g['full_name']) ?></td>
            <td><?= htmlspecialchars($g['email']) ?></td>
            <td><?= htmlspecialchars($g['phone']) ?></td>
            <td><?= $g['id_type'] ?></td>
            <td><?= htmlspecialchars($g['id_number']) ?></td>
            <td>
              <a href="bookings.php?guest_id=<?= $g['id'] ?>" class="btn btn-info btn-sm">Book Room</a>
              <a href="?delete=<?= $g['id'] ?>" class="btn btn-danger btn-sm" data-confirm="Delete this guest?">Delete</a>
            </td>
          </tr>
        <?php endwhile; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
