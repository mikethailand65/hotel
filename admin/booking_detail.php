<?php
/**
 * ไฟล์: booking_detail.php
 * หน้าที่: แสดงรายละเอียดและสถานะการจอง หลักฐานการชำระเงิน และให้ลูกค้ายกเลิกการจองได้ตามเงื่อนไข
 * ความปลอดภัย: ดึงเฉพาะการจองที่เป็นของผู้ใช้ที่ล็อกอินอยู่ (กันการดูของคนอื่นด้วยการแก้ id ใน URL)
 */

require_once __DIR__ . '/includes/auth.php';
require_user();

$id = (int)($_GET['id'] ?? 0);

$stmt = $pdo->prepare(
    'SELECT b.*, r.room_number, r.floor, t.name AS type_name, t.price_per_night,
            (SELECT image_path FROM room_images WHERE room_id = r.id
              ORDER BY is_cover DESC, id ASC LIMIT 1) AS cover_image
       FROM bookings b
       JOIN rooms r ON r.id = b.room_id
       JOIN room_types t ON t.id = r.room_type_id
      WHERE b.id = ? AND b.user_id = ?'
);
$stmt->execute([$id, current_user_id()]);
$booking = $stmt->fetch();

if (!$booking) {
    set_flash('danger', 'ไม่พบรายการจองนี้');
    redirect('my_bookings.php');
}

// ---------- ยกเลิกการจอง ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'cancel') {
    require_csrf();

    if (!can_cancel_booking($booking)) {
        set_flash('danger', 'ไม่สามารถยกเลิกรายการนี้ได้ (สถานะไม่เอื้ออำนวย หรือเลยกำหนดเวลายกเลิก)');
    } else {
        $upd = $pdo->prepare(
            "UPDATE bookings SET status = 'cancelled'
              WHERE id = ? AND user_id = ? AND status IN ('pending','confirmed')"
        );
        $upd->execute([$id, current_user_id()]);
        if ($upd->rowCount() > 0) {
            set_flash('success', 'ยกเลิกการจองเรียบร้อยแล้ว');
        } else {
            set_flash('danger', 'ไม่สามารถยกเลิกรายการนี้ได้');
        }
    }
    redirect('booking_detail.php?id=' . $id);
}

// ---------- หลักฐานการชำระเงินของรายการนี้ ----------
$stmt = $pdo->prepare('SELECT * FROM payments WHERE booking_id = ? ORDER BY id DESC');
$stmt->execute([$id]);
$payments = $stmt->fetchAll();

$has_open_payment = false;      // มีสลิปรอตรวจ หรือผ่านแล้ว
$paid_total = 0.0;
foreach ($payments as $p) {
    if (in_array($p['status'], ['pending', 'verified'], true)) {
        $has_open_payment = true;
    }
    if ($p['status'] === 'verified') {
        $paid_total += (float)$p['amount'];
    }
}

$can_pay    = in_array($booking['status'], ['pending', 'confirmed'], true) && !$has_open_payment;
$can_cancel = can_cancel_booking($booking);

$page_title = 'รายละเอียดการจอง ' . $booking['booking_code'];
include __DIR__ . '/includes/header.php';
?>

<div class="container py-4">
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="<?= url('my_bookings.php') ?>">การจองของฉัน</a></li>
            <li class="breadcrumb-item active" aria-current="page"><?= e($booking['booking_code']) ?></li>
        </ol>
    </nav>

    <div class="row g-4">
        <!-- ===== รายละเอียดการจอง ===== -->
        <div class="col-lg-7">
            <div class="box-soft">
                <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
                    <div>
                        <h3 class="mb-0"><?= e($booking['booking_code']) ?></h3>
                        <small class="text-muted">จองเมื่อ <?= e(thai_date($booking['created_at'])) ?></small>
                    </div>
                    <div class="fs-5"><?= status_badge(BOOKING_STATUS, $booking['status']) ?></div>
                </div>

                <div class="row g-3">
                    <div class="col-sm-5">
                        <img src="<?= e(image_url($booking['cover_image'])) ?>" class="img-fluid rounded"
                             style="height:150px;width:100%;object-fit:cover;" alt="ห้อง <?= e($booking['room_number']) ?>">
                    </div>
                    <div class="col-sm-7">
                        <h5 class="mb-1">ห้อง <?= e($booking['room_number']) ?></h5>
                        <div class="text-muted small mb-2"><?= e($booking['type_name']) ?> &middot; ชั้น <?= (int)$booking['floor'] ?></div>
                        <a href="<?= url('room_detail.php?id=' . (int)$booking['room_id']) ?>" class="small">ดูข้อมูลห้อง</a>
                    </div>
                </div>

                <table class="table table-sm mt-3 mb-0">
                    <tr><td>วันที่เข้าพัก</td><td class="text-end"><?= e(thai_date($booking['check_in'])) ?> (14:00 น.)</td></tr>
                    <tr><td>วันที่ออก</td><td class="text-end"><?= e(thai_date($booking['check_out'])) ?> (12:00 น.)</td></tr>
                    <tr><td>จำนวนคืน</td><td class="text-end"><?= (int)$booking['nights'] ?> คืน</td></tr>
                    <tr><td>จำนวนผู้เข้าพัก</td><td class="text-end"><?= (int)$booking['guests'] ?> ท่าน</td></tr>
                    <tr><td>ราคาต่อคืน</td><td class="text-end"><?= e(money($booking['price_per_night'])) ?></td></tr>
                    <tr class="fw-bold"><td>ราคารวม</td><td class="text-end room-price"><?= e(money($booking['total_price'])) ?></td></tr>
                    <?php if ($paid_total > 0): ?>
                    <tr><td>ชำระแล้ว (ตรวจสอบแล้ว)</td><td class="text-end text-success"><?= e(money($paid_total)) ?></td></tr>
                    <?php endif; ?>
                </table>

                <?php if (!empty($booking['special_request'])): ?>
                    <div class="mt-3">
                        <strong>ความต้องการเพิ่มเติม</strong>
                        <p class="mb-0"><?= nl2br(e($booking['special_request'])) ?></p>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- ===== การชำระเงินและการดำเนินการ ===== -->
        <div class="col-lg-5">
            <div class="box-soft mb-4">
                <h5 class="mb-3">หลักฐานการชำระเงิน</h5>

                <?php if (!$payments): ?>
                    <p class="text-muted">ยังไม่ได้แนบหลักฐานการชำระเงิน</p>
                <?php else: ?>
                    <?php foreach ($payments as $p): ?>
                    <div class="d-flex gap-3 align-items-start border-bottom pb-3 mb-3">
                        <a href="<?= e(image_url($p['slip_image'])) ?>" target="_blank" rel="noopener">
                            <img src="<?= e(image_url($p['slip_image'])) ?>" alt="สลิป"
                                 style="width:80px;height:100px;object-fit:cover;border-radius:.4rem;">
                        </a>
                        <div class="small">
                            <div><?= status_badge(PAYMENT_STATUS, $p['status']) ?></div>
                            <div class="mt-1">ยอดโอน: <strong><?= e(money($p['amount'])) ?></strong></div>
                            <div>โอนเมื่อ: <?= $p['paid_at'] ? e(thai_date($p['paid_at'])) . ' ' . e(date('H:i', strtotime($p['paid_at']))) . ' น.' : '-' ?></div>
                            <?php if (!empty($p['admin_note'])): ?>
                                <div class="text-danger">หมายเหตุ: <?= e($p['admin_note']) ?></div>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>

                <?php if ($can_pay): ?>
                    <a href="<?= url('payment.php?id=' . (int)$booking['id']) ?>" class="btn btn-gold w-100">
                        <i class="bi bi-upload me-1"></i>แนบหลักฐานการชำระเงิน
                    </a>
                <?php endif; ?>
            </div>

            <?php if ($can_cancel): ?>
            <div class="box-soft">
                <h5 class="mb-2">ยกเลิกการจอง</h5>
                <p class="small text-muted">
                    ยกเลิกได้ก่อนวันเข้าพักอย่างน้อย <?= CANCEL_BEFORE_DAYS ?> วัน
                    หากชำระเงินแล้ว กรุณาติดต่อโรงแรมเรื่องการคืนเงิน
                </p>
                <form method="post" action="" onsubmit="return confirm('ยืนยันการยกเลิกการจองนี้?');">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="cancel">
                    <button type="submit" class="btn btn-outline-danger w-100">ยกเลิกการจองนี้</button>
                </form>
            </div>
            <?php elseif (in_array($booking['status'], ['pending', 'confirmed'], true)): ?>
            <div class="alert alert-secondary small mb-0">
                เลยกำหนดเวลายกเลิกออนไลน์แล้ว (ต้องยกเลิกก่อนวันเข้าพักอย่างน้อย <?= CANCEL_BEFORE_DAYS ?> วัน) กรุณาติดต่อโรงแรมโดยตรง
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
