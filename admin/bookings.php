<?php
/** รายการจองทั้งหมด พร้อมกรองสถานะและค้นหา */
require_once __DIR__ . '/../includes/auth.php';
require_admin();

$status = $_GET['status'] ?? '';
$q      = trim($_GET['q'] ?? '');
$sql = 'SELECT b.*, u.fullname, r.room_number,
               (SELECT p.status FROM payments p WHERE p.booking_id = b.id ORDER BY p.id DESC LIMIT 1) AS pay_status
          FROM bookings b JOIN users u ON u.id = b.user_id JOIN rooms r ON r.id = b.room_id WHERE 1=1';
$params = [];
if (isset(BOOKING_STATUS[$status])) {
    $sql .= ' AND b.status = ?';
    $params[] = $status;
}
if ($q !== '') {
    $sql .= ' AND (b.booking_code LIKE ? OR u.fullname LIKE ? OR r.room_number LIKE ?)';
    array_push($params, "%$q%", "%$q%", "%$q%");
}
$stmt = $pdo->prepare($sql . ' ORDER BY b.id DESC LIMIT 200');
$stmt->execute($params);
$rows = $stmt->fetchAll();

$page_title = 'การจอง';
include __DIR__ . '/includes/header.php';
?>
<h2 class="mb-3">การจอง</h2>
<form class="row g-2 mb-3">
    <div class="col-md-4"><input class="form-control" name="q" value="<?= e($q) ?>" placeholder="รหัสจอง / ชื่อ / เลขห้อง"></div>
    <div class="col-md-3"><select class="form-select" name="status">
        <option value="">ทุกสถานะ</option>
        <?php foreach (BOOKING_STATUS as $k => $v): ?><option value="<?= e($k) ?>" <?= $status === $k ? 'selected' : '' ?>><?= e($v[0]) ?></option><?php endforeach; ?>
    </select></div>
    <div class="col-md-2"><button class="btn btn-gold w-100">ค้นหา</button></div>
</form>
<div class="box-soft table-responsive">
<table class="table table-hover align-middle mb-0">
    <tr><th>รหัส</th><th>ผู้จอง</th><th>ห้อง</th><th>เข้า - ออก</th><th class="text-end">ราคา</th><th>สถานะ</th><th>สลิป</th><th></th></tr>
    <?php foreach ($rows as $b): ?>
    <tr>
        <td><?= e($b['booking_code']) ?></td><td><?= e($b['fullname']) ?></td><td><?= e($b['room_number']) ?></td>
        <td class="small"><?= e(thai_date($b['check_in'])) ?> - <?= e(thai_date($b['check_out'])) ?></td>
        <td class="text-end"><?= e(money($b['total_price'])) ?></td>
        <td><?= status_badge(BOOKING_STATUS, $b['status']) ?></td>
        <td><?= $b['pay_status'] ? status_badge(PAYMENT_STATUS, $b['pay_status']) : '-' ?></td>
        <td><a class="btn btn-sm btn-outline-gold" href="<?= url('admin/booking_view.php?id=' . (int)$b['id']) ?>">จัดการ</a></td>
    </tr>
    <?php endforeach; ?>
    <?php if (!$rows): ?><tr><td colspan="8" class="text-center text-muted">ไม่พบรายการ</td></tr><?php endif; ?>
</table>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
