<?php
/** รายชื่อสมาชิก */
require_once __DIR__ . '/../includes/auth.php';
require_admin();
$users = $pdo->query('SELECT u.id, u.fullname, u.email, u.phone, u.created_at,
    (SELECT COUNT(*) FROM bookings b WHERE b.user_id = u.id) AS total FROM users u ORDER BY u.id DESC')->fetchAll();
$page_title = 'สมาชิก';
include __DIR__ . '/includes/header.php';
?>
<h2 class="mb-3">สมาชิก</h2>
<div class="box-soft table-responsive"><table class="table mb-0">
    <tr><th>ชื่อ</th><th>อีเมล</th><th>โทร</th><th>สมัครเมื่อ</th><th>จำนวนการจอง</th></tr>
    <?php foreach ($users as $u): ?>
    <tr><td><?= e($u['fullname']) ?></td><td><?= e($u['email']) ?></td><td><?= e($u['phone']) ?></td><td><?= e(thai_date($u['created_at'])) ?></td><td><?= (int)$u['total'] ?></td></tr>
    <?php endforeach; ?>
</table></div>
<?php include __DIR__ . '/includes/footer.php'; ?>
