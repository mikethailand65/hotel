<?php
/**
 * ไฟล์: booking.php
 * หน้าที่: ทำรายการจองห้องพัก
 *   - ต้องล็อกอินก่อน
 *   - ตรวจวันที่ จำนวนผู้เข้าพัก และห้องว่างซ้ำฝั่งเซิร์ฟเวอร์
 *   - คำนวณคืนและราคารวมจากราคาในฐานข้อมูล (ไม่เชื่อค่าจากฟอร์ม)
 *   - ใช้ Transaction + ล็อกแถวห้อง ป้องกันการจองซ้ำเมื่อมีคนกดพร้อมกัน
 */

require_once __DIR__ . '/includes/auth.php';
require_user();

$user = current_user($pdo);
if (!$user) {
    redirect('login.php');
}

// รับค่าจาก POST ตอนกดยืนยัน หรือ GET ตอนเปิดหน้าครั้งแรก
$src       = $_SERVER['REQUEST_METHOD'] === 'POST' ? $_POST : $_GET;
$room_id   = (int)($src['room_id'] ?? 0);
$check_in  = trim($src['check_in'] ?? '');
$check_out = trim($src['check_out'] ?? '');
$guests    = (int)($src['guests'] ?? 1);

// ---------- ดึงข้อมูลห้อง (ราคาดึงจากฐานข้อมูลเท่านั้น) ----------
$stmt = $pdo->prepare(
    'SELECT r.*, t.name AS type_name, t.price_per_night, t.max_guests,
            (SELECT image_path FROM room_images WHERE room_id = r.id
              ORDER BY is_cover DESC, id ASC LIMIT 1) AS cover_image
       FROM rooms r
       JOIN room_types t ON t.id = r.room_type_id
      WHERE r.id = ?'
);
$stmt->execute([$room_id]);
$room = $stmt->fetch();

if (!$room || $room['status'] !== 'available') {
    set_flash('danger', 'ไม่พบห้องพัก หรือห้องนี้ปิดปรับปรุง');
    redirect('rooms.php');
}

$back = 'room_detail.php?' . http_build_query([
    'id' => $room_id, 'check_in' => $check_in, 'check_out' => $check_out, 'guests' => max(1, $guests),
]);

// ---------- ตรวจวันที่และจำนวนผู้เข้าพัก ----------
if ($check_in === '' || $check_out === '') {
    set_flash('warning', 'กรุณาเลือกวันที่เข้าพักและวันที่ออกก่อนทำรายการจอง');
    redirect($back);
}
$date_error = validate_stay_dates($check_in, $check_out);
if ($date_error) {
    set_flash('warning', $date_error);
    redirect($back);
}
if ($guests < 1 || $guests > (int)$room['max_guests']) {
    set_flash('warning', 'ห้องนี้รองรับผู้เข้าพัก 1-' . (int)$room['max_guests'] . ' ท่าน');
    redirect($back);
}

$nights = calc_nights($check_in, $check_out);
$total  = calc_total((float)$room['price_per_night'], $nights);

$errors  = [];
$special = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();

    $special = trim($_POST['special_request'] ?? '');
    if (mb_strlen($special) > 500) {
        $errors[] = 'ข้อความเพิ่มเติมต้องไม่เกิน 500 ตัวอักษร';
    }
    if (empty($_POST['accept_terms'])) {
        $errors[] = 'กรุณายอมรับเงื่อนไขการจอง';
    }

    if (!$errors) {
        try {
            $pdo->beginTransaction();

            // ล็อกแถวห้องนี้ ทำให้คนที่จองห้องเดียวกันพร้อมกันต้องรอคิว
            $lock = $pdo->prepare('SELECT status FROM rooms WHERE id = ? FOR UPDATE');
            $lock->execute([$room_id]);
            $current_status = $lock->fetchColumn();

            if ($current_status !== 'available') {
                throw new RuntimeException('ห้องนี้ปิดปรับปรุงแล้ว ไม่สามารถจองได้');
            }
            if (!is_room_available($pdo, $room_id, $check_in, $check_out)) {
                throw new RuntimeException('ขออภัย ห้องนี้ถูกจองไปแล้วในช่วงวันที่เลือก');
            }

            // กันการกดจองซ้ำ: ผู้ใช้เดิมมีรายการจองห้องเดียวกัน ช่วงวันทับกัน ที่ยังไม่สิ้นสุด
            $dup = $pdo->prepare(
                "SELECT COUNT(*) FROM bookings
                  WHERE user_id = ? AND room_id = ?
                    AND status IN ('pending','confirmed','checked_in')
                    AND check_in < ? AND check_out > ?"
            );
            $dup->execute([$user['id'], $room_id, $check_out, $check_in]);
            if ((int)$dup->fetchColumn() > 0) {
                throw new RuntimeException('คุณมีรายการจองห้องนี้ในช่วงวันที่ดังกล่าวอยู่แล้ว');
            }

            $code = generate_booking_code($pdo);
            $ins = $pdo->prepare(
                'INSERT INTO bookings
                    (booking_code, user_id, room_id, check_in, check_out, nights, guests, total_price, special_request, status)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $ins->execute([
                $code, $user['id'], $room_id, $check_in, $check_out,
                $nights, $guests, $total,
                $special !== '' ? $special : null,
                'pending',
            ]);
            $booking_id = (int)$pdo->lastInsertId();

            $pdo->commit();

            set_flash('success', 'ทำรายการจองสำเร็จ รหัสการจอง ' . $code . ' กรุณาแนบหลักฐานการชำระเงินเพื่อให้เจ้าหน้าที่ตรวจสอบ');
            redirect('booking_detail.php?id=' . $booking_id);

        } catch (RuntimeException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $errors[] = $e->getMessage();
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('Booking error: ' . $e->getMessage());
            $errors[] = 'เกิดข้อผิดพลาดของระบบ ไม่สามารถบันทึกการจองได้ กรุณาลองใหม่อีกครั้ง';
        }
    }
} else {
    // เปิดหน้าครั้งแรก: ถ้าห้องไม่ว่างแล้วให้กลับไปหน้ารายละเอียด
    if (!is_room_available($pdo, $room_id, $check_in, $check_out)) {
        set_flash('danger', 'ขออภัย ห้องนี้ไม่ว่างในช่วงวันที่เลือก');
        redirect($back);
    }
}

$page_title = 'ยืนยันการจอง';
include __DIR__ . '/includes/header.php';
?>

<div class="container py-4">
    <div class="section-title mb-4">
        <h2>ยืนยันการจองห้องพัก</h2>
        <span class="line"></span>
    </div>

    <?php foreach ($errors as $err): ?>
        <div class="alert alert-danger"><?= e($err) ?></div>
    <?php endforeach; ?>

    <div class="row g-4">
        <!-- ===== สรุปการจอง ===== -->
        <div class="col-lg-6">
            <div class="room-card">
                <img src="<?= e(image_url($room['cover_image'])) ?>" alt="ห้อง <?= e($room['room_number']) ?>">
                <div class="p-4">
                    <h4 class="mb-1">ห้อง <?= e($room['room_number']) ?>
                        <span class="badge bg-light text-dark border fs-6 align-middle"><?= e($room['type_name']) ?></span>
                    </h4>
                    <table class="table table-sm mt-3 mb-0">
                        <tr><td>วันที่เข้าพัก</td><td class="text-end"><?= e(thai_date($check_in)) ?> (14:00 น.)</td></tr>
                        <tr><td>วันที่ออก</td><td class="text-end"><?= e(thai_date($check_out)) ?> (12:00 น.)</td></tr>
                        <tr><td>จำนวนคืน</td><td class="text-end"><?= $nights ?> คืน</td></tr>
                        <tr><td>จำนวนผู้เข้าพัก</td><td class="text-end"><?= $guests ?> ท่าน</td></tr>
                        <tr><td>ราคาต่อคืน</td><td class="text-end"><?= e(money($room['price_per_night'])) ?></td></tr>
                        <tr class="fw-bold">
                            <td>ราคารวมทั้งหมด</td>
                            <td class="text-end room-price"><?= e(money($total)) ?></td>
                        </tr>
                    </table>
                </div>
            </div>
        </div>

        <!-- ===== ฟอร์มยืนยัน ===== -->
        <div class="col-lg-6">
            <div class="box-soft">
                <h5 class="mb-3">ข้อมูลผู้จอง</h5>
                <div class="mb-3">
                    <div><strong><?= e($user['fullname']) ?></strong></div>
                    <div class="small text-muted"><?= e($user['email']) ?> &middot; <?= e($user['phone']) ?></div>
                    <a class="small" href="<?= url('profile.php') ?>">แก้ไขข้อมูลส่วนตัว</a>
                </div>

                <form method="post" action="" novalidate>
                    <?= csrf_field() ?>
                    <input type="hidden" name="room_id" value="<?= $room_id ?>">
                    <input type="hidden" name="check_in" value="<?= e($check_in) ?>">
                    <input type="hidden" name="check_out" value="<?= e($check_out) ?>">
                    <input type="hidden" name="guests" value="<?= $guests ?>">

                    <div class="mb-3">
                        <label for="special_request" class="form-label">ความต้องการเพิ่มเติม (ไม่บังคับ)</label>
                        <textarea id="special_request" name="special_request" rows="3" maxlength="500"
                                  class="form-control" placeholder="เช่น ขอเตียงเสริม ขอชั้นสูง"><?= e($special) ?></textarea>
                    </div>

                    <div class="small p-3 mb-3" style="background:var(--cream);border-radius:.5rem;">
                        <strong>เงื่อนไขการจอง</strong>
                        <ul class="mb-0 ps-3">
                            <li>เช็กอิน 14:00 น. เช็กเอาต์ 12:00 น.</li>
                            <li>รายการจองจะเป็น "รอการยืนยัน" จนกว่าเจ้าหน้าที่ตรวจสอบและอนุมัติ</li>
                            <li>ยกเลิกได้ก่อนวันเข้าพักอย่างน้อย <?= CANCEL_BEFORE_DAYS ?> วัน</li>
                            <li>แนบหลักฐานการโอนเงินได้หลังทำรายการจอง</li>
                        </ul>
                    </div>

                    <div class="form-check mb-4">
                        <input class="form-check-input" type="checkbox" name="accept_terms" id="accept_terms" value="1" required>
                        <label class="form-check-label" for="accept_terms">ฉันยอมรับเงื่อนไขการจองข้างต้น</label>
                    </div>

                    <div class="d-grid gap-2">
                        <button type="submit" class="btn btn-gold py-2">ยืนยันการจอง</button>
                        <a href="<?= url($back) ?>" class="btn btn-outline-gold">กลับไปแก้ไขวันที่</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
