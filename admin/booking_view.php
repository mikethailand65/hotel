<?php
/** จัดการการจอง 1 รายการ: เปลี่ยนสถานะ และตรวจสลิป */
require_once __DIR__ . '/../includes/auth.php';
require_admin();

// สถานะปัจจุบัน => สถานะถัดไปที่อนุญาต
const NEXT_STATUS = [
    'pending'    => ['confirmed' => 'ยืนยันการจอง', 'rejected' => 'ปฏิเสธ'],
    'confirmed'  => ['checked_in' => 'เช็กอิน', 'cancelled' => 'ยกเลิก'],
    'checked_in' => ['checked_out' => 'เช็กเอาต์'],
];

$id = (int)($_GET['id'] ?? 0);
$load = function () use ($pdo, $id) {
    $s = $pdo->prepare('SELECT b.*, u.fullname, u.email, u.phone, r.room_number
        FROM bookings b JOIN users u ON u.id = b.user_id JOIN rooms r ON r.id = b.room_id WHERE b.id = ?');
    $s->execute([$id]);
    return $s->fetch();
};
$booking = $load();
if (!$booking) {
    set_flash('danger', 'ไม่พบรายการจอง');
    redirect('admin/bookings.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = $_POST['action'] ?? '';
    try {
        $pdo->beginTransaction();
        // ล็อกห้องก่อน แล้วค่อยอ่านข้อมูลล่าสุด กันยืนยันซ้อนกัน
        $pdo->prepare('SELECT id FROM rooms WHERE id = ? FOR UPDATE')->execute([$booking['room_id']]);
        $s = $pdo->prepare('SELECT * FROM bookings WHERE id = ? FOR UPDATE');
        $s->execute([$id]);
        $now = $s->fetch();

        if ($action === 'status') {
            $to = $_POST['to'] ?? '';
            if (!isset(NEXT_STATUS[$now['status']][$to])) {
                throw new RuntimeException('เปลี่ยนสถานะนี้ไม่ได้ (อาจมีการเปลี่ยนไปแล้ว)');
            }
            if ($to === 'confirmed' && !is_room_available($pdo, (int)$now['room_id'], $now['check_in'], $now['check_out'], $id, false)) {
                throw new RuntimeException('ห้องนี้มีการจองที่ยืนยันแล้วทับช่วงวันดังกล่าว');
            }
            if ($to === 'checked_in' && (date('Y-m-d') < $now['check_in'] || date('Y-m-d') >= $now['check_out'])) {
                throw new RuntimeException('เช็กอินได้เฉพาะในช่วงวันเข้าพัก');
            }
            $pdo->prepare('UPDATE bookings SET status = ? WHERE id = ?')->execute([$to, $id]);
        } elseif ($action === 'payment') {
            $result = $_POST['result'] ?? '';
            $note   = mb_substr(trim($_POST['admin_note'] ?? ''), 0, 255);
            if (!in_array($result, ['verified', 'rejected'], true)) {
                throw new RuntimeException('คำสั่งไม่ถูกต้อง');
            }
            $u = $pdo->prepare("UPDATE payments SET status = ?, admin_note = ? WHERE id = ? AND booking_id = ? AND status = 'pending'");
            $u->execute([$result, $note !== '' ? $note : null, (int)($_POST['payment_id'] ?? 0), $id]);
            if ($u->rowCount() === 0) {
                throw new RuntimeException('สลิปนี้ถูกตรวจไปแล้ว');
            }
        }
        $pdo->commit();
        set_flash('success', 'บันทึกเรียบร้อย');
    } catch (RuntimeException | PDOException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('Admin booking: ' . $e->getMessage());
        set_flash('danger', $e instanceof PDOException ? 'บันทึกไม่สำเร็จ' : $e->getMessage());
    }
    redirect('admin/booking_view.php?id=' . $id);
}

$s = $pdo->prepare('SELECT * FROM payments WHERE booking_id = ? ORDER BY id DESC');
$s->execute([$id]);
$payments = $s->fetchAll();

$page_title = $booking['booking_code'];
include __DIR__ . '/includes/header.php';
?>
<h2 class="mb-3"><?= e($booking['booking_code']) ?> <?= status_badge(BOOKING_STATUS, $booking['status']) ?></h2>
<div class="row g-3">
<div class="col-lg-7"><div class="box-soft">
    <table class="table table-sm">
        <?php foreach ([
            'ผู้จอง' => $booking['fullname'], 'อีเมล' => $booking['email'], 'โทร' => $booking['phone'],
            'ห้อง' => $booking['room_number'], 'เข้าพัก' => thai_date($booking['check_in']), 'ออก' => thai_date($booking['check_out']),
            'คืน / ผู้เข้าพัก' => $booking['nights'] . ' / ' . $booking['guests'], 'ราคารวม' => money($booking['total_price']),
            'คำขอเพิ่มเติม' => $booking['special_request'] ?: '-',
        ] as $k => $v): ?><tr><td><?= e($k) ?></td><td><?= e($v) ?></td></tr><?php endforeach; ?>
    </table>
    <?php foreach (NEXT_STATUS[$booking['status']] ?? [] as $to => $label): ?>
    <form method="post" class="d-inline" onsubmit="return confirm('ยืนยันการทำรายการ?')">
        <?= csrf_field() ?><input type="hidden" name="action" value="status"><input type="hidden" name="to" value="<?= e($to) ?>">
        <button class="btn <?= in_array($to, ['rejected', 'cancelled'], true) ? 'btn-outline-danger' : 'btn-gold' ?>"><?= e($label) ?></button>
    </form>
    <?php endforeach; ?>
</div></div>
<div class="col-lg-5"><div class="box-soft">
    <h5>หลักฐานการชำระเงิน</h5>
    <?php if (!$payments): ?><p class="text-muted">ยังไม่มีสลิป</p><?php endif; ?>
    <?php foreach ($payments as $p): ?>
    <div class="border-bottom pb-3 mb-3">
        <a href="<?= e(image_url($p['slip_image'])) ?>" target="_blank" rel="noopener"><img src="<?= e(image_url($p['slip_image'])) ?>" alt="สลิป" class="img-fluid rounded" style="max-height:260px"></a>
        <div><?= status_badge(PAYMENT_STATUS, $p['status']) ?> <?= e(money($p['amount'])) ?> <small><?= e($p['paid_at']) ?></small></div>
        <?php if ($p['admin_note']): ?><div class="small text-danger"><?= e($p['admin_note']) ?></div><?php endif; ?>
        <?php if ($p['status'] === 'pending'): ?>
        <form method="post" class="mt-2">
            <?= csrf_field() ?><input type="hidden" name="action" value="payment"><input type="hidden" name="payment_id" value="<?= (int)$p['id'] ?>">
            <input class="form-control mb-2" name="admin_note" maxlength="255" placeholder="หมายเหตุถึงลูกค้า (ถ้ามี)">
            <button class="btn btn-sm btn-success" name="result" value="verified">ผ่าน</button>
            <button class="btn btn-sm btn-outline-danger" name="result" value="rejected">ไม่ผ่าน</button>
        </form>
        <?php endif; ?>
    </div>
    <?php endforeach; ?>
</div></div>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
