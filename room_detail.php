<?php
/**
 * ไฟล์: room_detail.php
 * หน้าที่: แสดงรายละเอียดห้องพัก รูปภาพ ตรวจห้องว่างตามวันที่เลือก
 *          คำนวณจำนวนคืนและราคารวม แล้วส่งต่อไปหน้า booking.php
 */

require_once __DIR__ . '/includes/auth.php';

$id = (int)($_GET['id'] ?? 0);

$stmt = $pdo->prepare(
    'SELECT r.*, t.name AS type_name, t.description AS type_description,
            t.price_per_night, t.max_guests
       FROM rooms r
       JOIN room_types t ON t.id = r.room_type_id
      WHERE r.id = ?'
);
$stmt->execute([$id]);
$room = $stmt->fetch();

if (!$room) {
    set_flash('danger', 'ไม่พบห้องพักที่ต้องการ');
    redirect('rooms.php');
}

$stmt = $pdo->prepare('SELECT image_path FROM room_images WHERE room_id = ? ORDER BY is_cover DESC, id ASC');
$stmt->execute([$id]);
$images = $stmt->fetchAll(PDO::FETCH_COLUMN);
if (!$images) {
    $images = [null];                      // ไม่มีรูป ใช้รูปสำรอง
}

// ---------- วันที่ / จำนวนผู้เข้าพัก ----------
$check_in  = trim($_GET['check_in'] ?? '');
$check_out = trim($_GET['check_out'] ?? '');
$guests    = max(1, min(10, (int)($_GET['guests'] ?? 1)));

$date_error = null;
$nights     = 0;
$total      = 0.0;
$available  = null;      // null = ยังไม่ได้เลือกวันที่

if ($check_in !== '' || $check_out !== '') {
    if ($check_in === '' || $check_out === '') {
        $date_error = 'กรุณาเลือกทั้งวันที่เข้าพักและวันที่ออก';
    } else {
        $date_error = validate_stay_dates($check_in, $check_out);
    }
    if (!$date_error) {
        $nights    = calc_nights($check_in, $check_out);
        $total     = calc_total((float)$room['price_per_night'], $nights);
        $available = is_room_available($pdo, $id, $check_in, $check_out);
    }
}

$too_many_guests = $guests > (int)$room['max_guests'];
$is_open         = $room['status'] === 'available';

$booking_link = url('booking.php?' . http_build_query([
    'room_id'   => $id,
    'check_in'  => $check_in,
    'check_out' => $check_out,
    'guests'    => $guests,
]));

$today = date('Y-m-d');
$page_title = 'ห้อง ' . $room['room_number'] . ' - ' . $room['type_name'];
include __DIR__ . '/includes/header.php';
?>

<div class="container py-4">
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="<?= url('rooms.php') ?>">ห้องพัก</a></li>
            <li class="breadcrumb-item active" aria-current="page">ห้อง <?= e($room['room_number']) ?></li>
        </ol>
    </nav>

    <div class="row g-4">
        <!-- ===== ซ้าย: รูปภาพและรายละเอียด ===== -->
        <div class="col-lg-7">
            <div id="roomCarousel" class="carousel slide mb-4" data-bs-ride="false">
                <div class="carousel-inner rounded-3 shadow-sm">
                    <?php foreach ($images as $i => $img): ?>
                    <div class="carousel-item <?= $i === 0 ? 'active' : '' ?>">
                        <img src="<?= e(image_url($img)) ?>" class="d-block w-100"
                             style="height:420px;object-fit:cover;" alt="ห้อง <?= e($room['room_number']) ?> รูปที่ <?= $i + 1 ?>">
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php if (count($images) > 1): ?>
                <button class="carousel-control-prev" type="button" data-bs-target="#roomCarousel" data-bs-slide="prev">
                    <span class="carousel-control-prev-icon" aria-hidden="true"></span>
                    <span class="visually-hidden">ก่อนหน้า</span>
                </button>
                <button class="carousel-control-next" type="button" data-bs-target="#roomCarousel" data-bs-slide="next">
                    <span class="carousel-control-next-icon" aria-hidden="true"></span>
                    <span class="visually-hidden">ถัดไป</span>
                </button>
                <?php endif; ?>
            </div>

            <div class="box-soft">
                <div class="d-flex justify-content-between align-items-start flex-wrap gap-2">
                    <div>
                        <h2 class="mb-1">ห้อง <?= e($room['room_number']) ?></h2>
                        <span class="badge bg-light text-dark border"><?= e($room['type_name']) ?></span>
                        <?= status_badge(ROOM_STATUS, $room['status']) ?>
                    </div>
                </div>

                <hr>
                <div class="row text-center g-3 mb-3">
                    <div class="col-4"><i class="bi bi-people fs-4" style="color:var(--gold-dark)"></i><div class="small">สูงสุด <?= (int)$room['max_guests'] ?> ท่าน</div></div>
                    <div class="col-4"><i class="bi bi-building fs-4" style="color:var(--gold-dark)"></i><div class="small">ชั้น <?= (int)$room['floor'] ?></div></div>
                    <div class="col-4"><i class="bi bi-clock fs-4" style="color:var(--gold-dark)"></i><div class="small">เช็กอิน 14:00 / เช็กเอาต์ 12:00</div></div>
                </div>

                <h5>รายละเอียดห้อง</h5>
                <p><?= nl2br(e((string)$room['description'])) ?></p>

                <h5>เกี่ยวกับห้องประเภท <?= e($room['type_name']) ?></h5>
                <p class="mb-0"><?= nl2br(e((string)$room['type_description'])) ?></p>
            </div>
        </div>

        <!-- ===== ขวา: ตรวจห้องว่างและจอง ===== -->
        <div class="col-lg-5">
            <div class="box-soft" style="position:sticky;top:90px;">
                <div class="room-price fs-3 mb-3"><?= number_format((float)$room['price_per_night']) ?> บาท <small class="text-muted fs-6">/ คืน</small></div>

                <form method="get" action="">
                    <input type="hidden" name="id" value="<?= $id ?>">
                    <div class="row g-3">
                        <div class="col-6">
                            <label for="check_in" class="form-label">วันที่เข้าพัก</label>
                            <input type="date" id="check_in" name="check_in" class="form-control"
                                   min="<?= e($today) ?>" value="<?= e($check_in) ?>" required>
                        </div>
                        <div class="col-6">
                            <label for="check_out" class="form-label">วันที่ออก</label>
                            <input type="date" id="check_out" name="check_out" class="form-control"
                                   min="<?= e($today) ?>" value="<?= e($check_out) ?>" required>
                        </div>
                        <div class="col-12">
                            <label for="guests" class="form-label">จำนวนผู้เข้าพัก</label>
                            <select id="guests" name="guests" class="form-select">
                                <?php for ($i = 1; $i <= (int)$room['max_guests']; $i++): ?>
                                    <option value="<?= $i ?>" <?= $guests === $i ? 'selected' : '' ?>><?= $i ?> ท่าน</option>
                                <?php endfor; ?>
                            </select>
                        </div>
                        <div class="col-12">
                            <button type="submit" class="btn btn-outline-gold w-100">ตรวจสอบห้องว่าง</button>
                        </div>
                    </div>
                </form>

                <hr>

                <?php if ($date_error): ?>
                    <div class="alert alert-warning mb-0"><?= e($date_error) ?></div>

                <?php elseif (!$is_open): ?>
                    <div class="alert alert-secondary mb-0">ห้องนี้ปิดปรับปรุง ไม่สามารถจองได้ในขณะนี้</div>

                <?php elseif ($available === null): ?>
                    <p class="text-muted mb-0">เลือกวันที่เข้าพักและวันที่ออก แล้วกด "ตรวจสอบห้องว่าง" เพื่อดูราคารวม</p>

                <?php elseif ($available === false): ?>
                    <div class="alert alert-danger mb-2">ขออภัย ห้องนี้ไม่ว่างในช่วงวันที่เลือก</div>
                    <a href="<?= url('rooms.php?' . http_build_query(['check_in' => $check_in, 'check_out' => $check_out, 'guests' => $guests])) ?>"
                       class="btn btn-gold w-100">ดูห้องอื่นที่ว่างในช่วงเวลานี้</a>

                <?php else: ?>
                    <div class="alert alert-success py-2">ห้องว่างในช่วงวันที่เลือก</div>
                    <table class="table table-sm mb-3">
                        <tr><td>เข้าพัก</td><td class="text-end"><?= e(thai_date($check_in)) ?></td></tr>
                        <tr><td>ออก</td><td class="text-end"><?= e(thai_date($check_out)) ?></td></tr>
                        <tr><td>จำนวนคืน</td><td class="text-end"><?= $nights ?> คืน</td></tr>
                        <tr><td>ผู้เข้าพัก</td><td class="text-end"><?= $guests ?> ท่าน</td></tr>
                        <tr class="fw-bold"><td>ราคารวม</td><td class="text-end room-price"><?= e(money($total)) ?></td></tr>
                    </table>
                    <?php if ($too_many_guests): ?>
                        <div class="alert alert-warning">ห้องนี้รองรับสูงสุด <?= (int)$room['max_guests'] ?> ท่าน</div>
                    <?php else: ?>
                        <a href="<?= e($booking_link) ?>" class="btn btn-gold w-100 py-2">จองห้องนี้</a>
                        <?php if (!is_user_logged_in()): ?>
                            <div class="form-text text-center mt-2">ต้องเข้าสู่ระบบก่อนทำรายการจอง</div>
                        <?php endif; ?>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
