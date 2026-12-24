<?php
/** ภาพรวมระบบ */
require_once __DIR__ . '/../includes/auth.php';
require_admin();

$count = function (string $sql, array $p = []) use ($pdo) {
    $s = $pdo->prepare($sql);
    $s->execute($p);
    return $s->fetchColumn();
};
$today = date('Y-m-d');
$cards = [
    'การจองรอยืนยัน'     => $count("SELECT COUNT(*) FROM bookings WHERE status = 'pending'"),
    'สลิปรอตรวจ'         => $count("SELECT COUNT(*) FROM payments WHERE status = 'pending'"),
    'เข้าพักวันนี้'        => $count("SELECT COUNT(*) FROM bookings WHERE status = 'confirmed' AND check_in = ?", [$today]),
    'เช็กเอาต์วันนี้'       => $count("SELECT COUNT(*) FROM bookings WHERE status = 'checked_in' AND check_out = ?", [$today]),
    'ห้องที่เปิดให้จอง'    => $count("SELECT COUNT(*) FROM rooms WHERE status = 'available'"),
    'สมาชิก'             => $count('SELECT COUNT(*) FROM users'),
    'ยอดสลิปผ่านเดือนนี้' => money($count("SELECT COALESCE(SUM(amount),0) FROM payments WHERE status = 'verified' AND paid_at >= ?", [date('Y-m-01')])),
];
$page_title = 'ภาพรวม';
include __DIR__ . '/includes/header.php';
?>
<h2 class="mb-3">ภาพรวม</h2>
<div class="row g-3">
    <?php foreach ($cards as $label => $value): ?>
    <div class="col-6 col-lg-3"><div class="box-soft h-100"><div class="small text-muted"><?= e($label) ?></div><div class="fs-3 room-price"><?= e($value) ?></div></div></div>
    <?php endforeach; ?>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
