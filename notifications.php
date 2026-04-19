<?php
require_once __DIR__ . '/config/config.php';
requireLogin();

$uid = (int)$_SESSION['user_id'];

// Mark all as read
$conn->query("UPDATE notifications SET is_read=1 WHERE user_id=$uid");

$notifs = $conn->query("SELECT * FROM notifications WHERE user_id=$uid ORDER BY created_at DESC LIMIT 50");

$pageTitle = 'Notifications';
require_once __DIR__ . '/includes/header.php';
?>

<div class="card">
  <div class="card-header"><h2>All Notifications</h2></div>
  <div class="card-body" style="padding:0;">
    <?php if ($notifs->num_rows === 0): ?>
      <p style="padding:24px;text-align:center;color:var(--muted);">No notifications yet.</p>
    <?php endif; ?>
    <?php while ($n = $notifs->fetch_assoc()): ?>
      <div style="padding:14px 22px;border-bottom:1px solid var(--border);display:flex;gap:14px;align-items:flex-start;">
        <div style="color:var(--accent2);font-size:18px;margin-top:2px;">🔔</div>
        <div>
          <div style="font-size:.9rem;"><?= htmlspecialchars($n['message']) ?></div>
          <div class="text-muted" style="font-size:.78rem;margin-top:3px;">
            <?= date('M j, Y — g:i a', strtotime($n['created_at'])) ?>
          </div>
        </div>
      </div>
    <?php endwhile; ?>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
