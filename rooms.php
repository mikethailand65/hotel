<?php
/**
 * ไฟล์: rooms.php
 * หน้าที่: แสดงห้องพักทั้งหมด พร้อมค้นหาตามประเภท ช่วงราคา จำนวนผู้เข้าพัก
 *          และตรวจห้องว่างตามช่วงวันที่เข้าพัก-ออก
 */

require_once __DIR__ . '/includes/auth.php';

/** แปลงค่าราคาจากฟอร์มให้ปลอดภัย: ต้องเป็นตัวเลขไม่ติดลบ ไม่เช่นนั้นคืนค่าว่าง */
function clean_price($value)
{
    if ($value === null || $value === '' || !is_numeric($value) || (float)$value < 0) {
        return '';
    }
    return (float)$value;
}

$check_in  = trim($_GET['check_in'] ?? '');
$check_out = trim($_GET['check_out'] ?? '');
$guests    = (int)($_GET['guests'] ?? 0);
$type_id   = (int)($_GET['type_id'] ?? 0);
$min_price = clean_price($_GET['min_price'] ?? '');
$max_price = clean_price($_GET['max_price'] ?? '');

// ถ้ากรอกราคาต่ำสุดมากกว่าสูงสุด ให้สลับกัน
if ($min_price !== '' && $max_price !== '' && $min_price > $max_price) {
    [$min_price, $max_price] = [$max_price, $min_price];
}
if ($guests < 0 || $guests > 10) {
    $guests = 0;
}

// ---------- ตรวจวันที่ ----------
$date_error = null;
$nights = 0;
if ($check_in !== '' || $check_out !== '') {
    if ($check_in === '' || $check_out === '') {
        $date_error = 'กรุณาเลือกทั้งวันที่เข้าพักและวันที่ออก';
    } else {
        $date_error = validate_stay_dates($check_in, $check_out);
    }
    if ($date_error) {
        $check_in = $check_out = '';       // วันที่ไม่ถูกต้อง ไม่นำมากรองห้อง
    } else {
        $nights = calc_nights($check_in, $check_out);
    }
}

// ---------- ค้นหาห้อง ----------
$rooms = search_rooms(
    $pdo,
    $check_in !== '' ? $check_in : null,
    $check_out !== '' ? $check_out : null,
    ['type_id' => $type_id, 'min_price' => $min_price, 'max_price' => $max_price, 'guests' => $guests]
);

$types = $pdo->query('SELECT id, name FROM room_types ORDER BY price_per_night ASC')->fetchAll();
$today = date('Y-m-d');

$page_title = 'ห้องพัก';
include __DIR__ . '/includes/header.php';
?>

<div class="container py-4">
    <div class="section-title mb-4">
        <h2>ห้องพักทั้งหมด</h2>
        <span class="line"></span>
    </div>

    <!-- ===== ฟอร์มค้นหา ===== -->
    <form method="get" action="" class="box-soft mb-4">
        <div class="row g-3 align-items-end">
            <div class="col-md-3">
                <label for="check_in" class="form-label">วันที่เข้าพัก</label>
                <input type="date" id="check_in" name="check_in" class="form-control"
                       min="<?= e($today) ?>" value="<?= e($check_in) ?>">
            </div>
            <div class="col-md-3">
                <label for="check_out" class="form-label">วันที่ออก</label>
                <input type="date" id="check_out" name="check_out" class="form-control"
                       min="<?= e($today) ?>" value="<?= e($check_out) ?>">
            </div>
            <div class="col-md-3">
                <label for="type_id" class="form-label">ประเภทห้อง</label>
                <select id="type_id" name="type_id" class="form-select">
                    <option value="">ทุกประเภท</option>
                    <?php foreach ($types as $t): ?>
                        <option value="<?= (int)$t['id'] ?>" <?= $type_id === (int)$t['id'] ? 'selected' : '' ?>><?= e($t['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label for="guests" class="form-label">จำนวนผู้เข้าพัก</label>
                <select id="guests" name="guests" class="form-select">
                    <option value="">ไม่ระบุ</option>
                    <?php for ($i = 1; $i <= 4; $i++): ?>
                        <option value="<?= $i ?>" <?= $guests === $i ? 'selected' : '' ?>><?= $i ?> ท่าน</option>
                    <?php endfor; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label for="min_price" class="form-label">ราคาต่ำสุด (บาท/คืน)</label>
                <input type="number" id="min_price" name="min_price" class="form-control" min="0" step="100"
                       value="<?= e($min_price) ?>">
            </div>
            <div class="col-md-3">
                <label for="max_price" class="form-label">ราคาสูงสุด (บาท/คืน)</label>
                <input type="number" id="max_price" name="max_price" class="form-control" min="0" step="100"
                       value="<?= e($max_price) ?>">
            </div>
            <div class="col-md-3">
                <button type="submit" class="btn btn-gold w-100"><i class="bi bi-search me-1"></i>ค้นหา</button>
            </div>
            <div class="col-md-3">
                <a href="<?= url('rooms.php') ?>" class="btn btn-outline-gold w-100">ล้างตัวกรอง</a>
            </div>
        </div>
    </form>

    <?php if ($date_error): ?>
        <div class="alert alert-warning"><?= e($date_error) ?></div>
    <?php endif; ?>

    <?php if ($nights > 0): ?>
        <div class="alert alert-info">
            แสดงเฉพาะห้องที่ว่างวันที่ <strong><?= e(thai_date($check_in)) ?></strong>
            ถึง <strong><?= e(thai_date($check_out)) ?></strong> (<?= $nights ?> คืน)
        </div>
    <?php endif; ?>

    <p class="text-muted">พบห้องพัก <?= count($rooms) ?> ห้อง</p>

    <?php if (!$rooms): ?>
        <div class="box-soft text-center py-5">
            <i class="bi bi-emoji-frown fs-1" style="color:var(--gold-dark)"></i>
            <p class="mt-3 mb-0">ไม่พบห้องพักที่ตรงกับเงื่อนไข ลองเปลี่ยนวันที่หรือปรับตัวกรองดูครับ</p>
        </div>
    <?php else: ?>
    <div class="row g-4">
        <?php foreach ($rooms as $r): ?>
        <?php
            $detail_query = http_build_query(array_filter([
                'id'        => $r['id'],
                'check_in'  => $check_in,
                'check_out' => $check_out,
                'guests'    => $guests ?: null,
            ], fn($v) => $v !== '' && $v !== null));
        ?>
        <div class="col-md-6 col-lg-4">
            <div class="room-card d-flex flex-column">
                <img src="<?= e(image_url($r['cover_image'])) ?>" alt="ห้อง <?= e($r['room_number']) ?>">
                <div class="p-3 d-flex flex-column flex-grow-1">
                    <div class="d-flex justify-content-between align-items-start mb-1">
                        <h5 class="mb-0">ห้อง <?= e($r['room_number']) ?></h5>
                        <span class="badge bg-light text-dark border"><?= e($r['type_name']) ?></span>
                    </div>
                    <p class="small text-muted mb-2">
                        <i class="bi bi-people me-1"></i>สูงสุด <?= (int)$r['max_guests'] ?> ท่าน
                        &middot; ชั้น <?= (int)$r['floor'] ?>
                    </p>
                    <p class="small flex-grow-1"><?= e(mb_strimwidth((string)$r['description'], 0, 90, '...')) ?></p>
                    <div class="room-price"><?= number_format((float)$r['price_per_night']) ?> บาท / คืน</div>
                    <?php if ($nights > 0): ?>
                        <div class="small text-muted mb-1">
                            รวม <?= $nights ?> คืน: <strong><?= e(money(calc_total((float)$r['price_per_night'], $nights))) ?></strong>
                        </div>
                    <?php endif; ?>
                    <a href="<?= url('room_detail.php?' . $detail_query) ?>" class="btn btn-gold mt-2">ดูรายละเอียด</a>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
