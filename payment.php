<?php
/**
 * ไฟล์: payment.php
 * หน้าที่: แนบหลักฐานการชำระเงิน (สลิปโอนเงิน) ของรายการจอง
 *   - ตรวจว่าเป็นการจองของผู้ใช้เองและยังชำระได้
 *   - ตรวจชนิด/ขนาดไฟล์ภาพก่อนบันทึก (ผ่านฟังก์ชัน upload_image)
 */

require_once __DIR__ . '/includes/auth.php';
require_user();

// ===== ข้อมูลบัญชีรับโอน: แก้เป็นข้อมูลจริงของโรงแรมได้ที่นี่ =====
$bank = [
    'bank_name'    => 'ธนาคารกสิกรไทย',
    'account_name' => 'บริษัท ออรัม โฮเทล จำกัด',
    'account_no'   => '123-4-56789-0',
];

$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);

$stmt = $pdo->prepare(
    'SELECT b.*, r.room_number, t.name AS type_name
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

$detail_url = 'booking_detail.php?id=' . $id;

if (!in_array($booking['status'], ['pending', 'confirmed'], true)) {
    set_flash('warning', 'รายการจองนี้ไม่สามารถแนบหลักฐานการชำระเงินได้');
    redirect($detail_url);
}

// มีสลิปรอตรวจ หรือชำระครบแล้ว ไม่ต้องส่งซ้ำ
$stmt = $pdo->prepare(
    "SELECT
        SUM(status = 'pending') AS pending_count,
        COALESCE(SUM(CASE WHEN status = 'verified' THEN amount END), 0) AS verified_total
       FROM payments WHERE booking_id = ?"
);
$stmt->execute([$id]);
$pay_info = $stmt->fetch();

if ((int)$pay_info['pending_count'] > 0) {
    set_flash('info', 'คุณแนบหลักฐานแล้ว กรุณารอเจ้าหน้าที่ตรวจสอบ');
    redirect($detail_url);
}
if ((float)$pay_info['verified_total'] >= (float)$booking['total_price']) {
    set_flash('info', 'รายการนี้ชำระเงินครบแล้ว');
    redirect($detail_url);
}

$errors = [];
$old = [
    'amount'  => number_format((float)$booking['total_price'], 2, '.', ''),
    'paid_at' => date('Y-m-d\TH:i'),
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();

    $old['amount']  = trim($_POST['amount'] ?? '');
    $old['paid_at'] = trim($_POST['paid_at'] ?? '');

    // ตรวจยอดเงิน
    if (!is_numeric($old['amount']) || (float)$old['amount'] <= 0) {
        $errors['amount'] = 'กรุณากรอกยอดเงินที่โอนให้ถูกต้อง';
    } elseif ((float)$old['amount'] > (float)$booking['total_price']) {
        $errors['amount'] = 'ยอดเงินต้องไม่เกินราคารวมของการจอง';
    }

    // ตรวจวันเวลาที่โอน (ห้ามเป็นอนาคต)
    $paid_dt = DateTime::createFromFormat('Y-m-d\TH:i', $old['paid_at']);
    if (!$paid_dt || $paid_dt->format('Y-m-d\TH:i') !== $old['paid_at']) {
        $errors['paid_at'] = 'รูปแบบวันเวลาที่โอนไม่ถูกต้อง';
    } elseif ($paid_dt > new DateTime('+5 minutes')) {
        $errors['paid_at'] = 'วันเวลาที่โอนต้องไม่เป็นเวลาในอนาคต';
    }

    // ตรวจและอัปโหลดไฟล์สลิป
    $slip_path = '';
    if (!$errors) {
        $up = upload_image($_FILES['slip'] ?? [], 'slips', 'slip');
        if (!$up['ok']) {
            $errors['slip'] = $up['error'];
        } else {
            $slip_path = $up['path'];
        }
    }

    // บันทึกลงฐานข้อมูล
    if (!$errors) {
        try {
            $ins = $pdo->prepare(
                "INSERT INTO payments (booking_id, amount, method, slip_image, status, paid_at)
                 VALUES (?, ?, 'bank_transfer', ?, 'pending', ?)"
            );
            $ins->execute([
                $id,
                round((float)$old['amount'], 2),
                $slip_path,
                $paid_dt->format('Y-m-d H:i:s'),
            ]);
            set_flash('success', 'แนบหลักฐานการชำระเงินเรียบร้อยแล้ว กรุณารอเจ้าหน้าที่ตรวจสอบ');
            redirect($detail_url);
        } catch (PDOException $e) {
            delete_upload($slip_path);     // บันทึกไม่สำเร็จ ลบไฟล์ที่เพิ่งอัปโหลด
            error_log('Payment insert error: ' . $e->getMessage());
            $errors['general'] = 'เกิดข้อผิดพลาด ไม่สามารถบันทึกข้อมูลได้ กรุณาลองใหม่';
        }
    }
}

$page_title = 'แนบหลักฐานการชำระเงิน';
include __DIR__ . '/includes/header.php';
?>

<div class="container py-4">
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="<?= url('my_bookings.php') ?>">การจองของฉัน</a></li>
            <li class="breadcrumb-item"><a href="<?= url($detail_url) ?>"><?= e($booking['booking_code']) ?></a></li>
            <li class="breadcrumb-item active" aria-current="page">แนบหลักฐานการชำระเงิน</li>
        </ol>
    </nav>

    <div class="row g-4 justify-content-center">
        <div class="col-lg-5">
            <div class="box-soft h-100">
                <h5 class="mb-3">ข้อมูลการโอนเงิน</h5>
                <table class="table table-sm">
                    <tr><td>รหัสการจอง</td><td class="text-end"><?= e($booking['booking_code']) ?></td></tr>
                    <tr><td>ห้อง</td><td class="text-end"><?= e($booking['room_number']) ?> (<?= e($booking['type_name']) ?>)</td></tr>
                    <tr class="fw-bold"><td>ยอดที่ต้องชำระ</td><td class="text-end room-price"><?= e(money($booking['total_price'])) ?></td></tr>
                </table>
                <div class="p-3" style="background:var(--cream);border-radius:.5rem;">
                    <div class="small text-muted">โอนเงินเข้าบัญชี</div>
                    <div class="fw-semibold"><?= e($bank['bank_name']) ?></div>
                    <div class="fs-5" style="letter-spacing:.05em;"><?= e($bank['account_no']) ?></div>
                    <div><?= e($bank['account_name']) ?></div>
                </div>
                <p class="small text-muted mt-3 mb-0">หลังโอนเงินแล้ว กรุณาถ่ายภาพหรือแคปหน้าจอสลิป แล้วแนบในฟอร์มด้านข้าง</p>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="box-soft">
                <h5 class="mb-3">แนบหลักฐานการชำระเงิน</h5>

                <?php if (isset($errors['general'])): ?>
                    <div class="alert alert-danger"><?= e($errors['general']) ?></div>
                <?php endif; ?>

                <form method="post" action="" enctype="multipart/form-data" novalidate>
                    <?= csrf_field() ?>
                    <input type="hidden" name="id" value="<?= $id ?>">

                    <div class="mb-3">
                        <label for="amount" class="form-label">ยอดเงินที่โอน (บาท)</label>
                        <input type="number" id="amount" name="amount" step="0.01" min="0.01"
                               max="<?= e($booking['total_price']) ?>" required
                               class="form-control <?= isset($errors['amount']) ? 'is-invalid' : '' ?>"
                               value="<?= e($old['amount']) ?>">
                        <div class="invalid-feedback"><?= e($errors['amount'] ?? '') ?></div>
                    </div>

                    <div class="mb-3">
                        <label for="paid_at" class="form-label">วันและเวลาที่โอน</label>
                        <input type="datetime-local" id="paid_at" name="paid_at" required
                               max="<?= e(date('Y-m-d\TH:i')) ?>"
                               class="form-control <?= isset($errors['paid_at']) ? 'is-invalid' : '' ?>"
                               value="<?= e($old['paid_at']) ?>">
                        <div class="invalid-feedback"><?= e($errors['paid_at'] ?? '') ?></div>
                    </div>

                    <div class="mb-4">
                        <label for="slip" class="form-label">ไฟล์สลิป</label>
                        <input type="file" id="slip" name="slip" accept="image/jpeg,image/png,image/webp" required
                               class="form-control <?= isset($errors['slip']) ? 'is-invalid' : '' ?>">
                        <div class="invalid-feedback"><?= e($errors['slip'] ?? '') ?></div>
                        <div class="form-text">รองรับไฟล์ JPG, PNG, WEBP ขนาดไม่เกิน <?= (int)(MAX_UPLOAD_SIZE / 1024 / 1024) ?> MB</div>
                    </div>

                    <div class="d-grid gap-2">
                        <button type="submit" class="btn btn-gold py-2">ส่งหลักฐานการชำระเงิน</button>
                        <a href="<?= url($detail_url) ?>" class="btn btn-outline-gold">ไว้ทีหลัง</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
