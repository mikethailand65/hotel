<?php
/**
 * ไฟล์: my_bookings.php
 * หน้าที่: แสดงประวัติและสถานะการจองทั้งหมดของสมาชิกที่ล็อกอินอยู่
 */

require_once __DIR__ . '/includes/auth.php';
require_user();

// แท็บกรองรายการ (ใช้ค่าจากรายการที่กำหนดไว้เท่านั้น)
$tabs = [
    'all'     => ['ทั้งหมด', null],
    'active'  => ['กำลังดำเนินการ', "'pending','confirmed','checked_in'"],
    'history' => ['ประวัติ', "'checked_out','cancelled','rejected'"],
];
$tab = $_GET['tab'] ?? 'all';
if (!isset($tabs[$tab])) {
    $tab = 'all';
}

$sql = "SELECT b.*, r.room_number, t.name AS type_name,
               (SELECT p.status FROM payments p
                 WHERE p.booking_id = b.id ORDER BY p.id DESC LIMIT 1) AS pay_status
          FROM bookings b
          JOIN rooms r ON r.id = b.room_id
          JOIN room_types t ON t.id = r.room_type_id
         WHERE b.user_id = ?";
if ($tabs[$tab][1] !== null) {
    $sql .= ' AND b.status IN (' . $tabs[$tab][1] . ')';
}
$sql .= ' ORDER BY b.created_at DESC, b.id DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute([current_user_id()]);
$bookings = $stmt->fetchAll();

$page_title = 'การจองของฉัน';
include __DIR__ . '/includes/header.php';
?>

<div class="container py-4">
    <div class="section-title mb-4">
        <h2>การจองของฉัน</h2>
        <span class="line"></span>
    </div>

    <ul class="nav nav-pills mb-3 gap-2">
        <?php foreach ($tabs as $key => $t): ?>
        <li class="nav-item">
            <a class="nav-link <?= $tab === $key ? 'active' : '' ?>"
               style="<?= $tab === $key ? 'background:var(--brown-700);' : 'color:var(--brown-700);' ?>"
               href="<?= url('my_bookings.php?tab=' . $key) ?>"><?= e($t[0]) ?></a>
        </li>
        <?php endforeach; ?>
    </ul>

    <?php if (!$bookings): ?>
        <div class="box-soft text-center py-5">
            <i class="bi bi-calendar-x fs-1" style="color:var(--gold-dark)"></i>
            <p class="mt-3">ยังไม่มีรายการจองในหมวดนี้</p>
            <a href="<?= url('rooms.php') ?>" class="btn btn-gold">เลือกห้องพัก</a>
        </div>
    <?php else: ?>
    <div class="box-soft p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead style="background:var(--cream-dark);">
                    <tr>
                        <th>รหัสการจอง</th>
                        <th>ห้อง</th>
                        <th>เข้าพัก - ออก</th>
                        <th class="text-center">คืน</th>
                        <th class="text-end">ราคารวม</th>
                        <th>สถานะ</th>
                        <th>การชำระเงิน</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($bookings as $b): ?>
                    <tr>
                        <td class="fw-semibold"><?= e($b['booking_code']) ?></td>
                        <td><?= e($b['room_number']) ?> <small class="text-muted">(<?= e($b['type_name']) ?>)</small></td>
                        <td class="small"><?= e(thai_date($b['check_in'])) ?><br>ถึง <?= e(thai_date($b['check_out'])) ?></td>
                        <td class="text-center"><?= (int)$b['nights'] ?></td>
                        <td class="text-end"><?= e(money($b['total_price'])) ?></td>
                        <td><?= status_badge(BOOKING_STATUS, $b['status']) ?></td>
                        <td>
                            <?php if ($b['pay_status']): ?>
                                <?= status_badge(PAYMENT_STATUS, $b['pay_status']) ?>
                            <?php else: ?>
                                <span class="badge bg-light text-dark border">ยังไม่แนบสลิป</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-end">
                            <a href="<?= url('booking_detail.php?id=' . (int)$b['id']) ?>" class="btn btn-sm btn-outline-gold">รายละเอียด</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
