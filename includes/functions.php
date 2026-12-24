<?php
/**
 * ไฟล์: includes/functions.php
 * หน้าที่: ฟังก์ชันกลางที่ใช้ร่วมกันทั้งระบบ
 *   - ป้องกัน XSS / CSRF
 *   - ข้อความแจ้งเตือน (flash)
 *   - ตรวจวันที่, คำนวณคืนและราคา
 *   - ตรวจห้องว่าง / ค้นหาห้องว่าง
 *   - อัปโหลดรูปภาพอย่างปลอดภัย
 *   - แปลงสถานะ, วันที่, เงิน เป็นข้อความภาษาไทย
 */

require_once __DIR__ . '/../config/database.php';

/* =====================================================
   พื้นฐาน: escape, URL, redirect
   ===================================================== */

/** ป้องกัน XSS: ใช้ครอบทุกค่าที่นำมาแสดงใน HTML */
function e($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

/** สร้าง URL ภายในเว็บ เช่น url('rooms.php') */
function url(string $path = ''): string
{
    return BASE_URL . '/' . ltrim($path, '/');
}

/** ส่งผู้ใช้ไปหน้าอื่น (เฉพาะภายในเว็บ) แล้วหยุดการทำงาน */
function redirect(string $path): void
{
    header('Location: ' . url($path));
    exit;
}

/* =====================================================
   CSRF Token
   ===================================================== */

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/** ใส่ในทุกฟอร์ม POST: <?= csrf_field() ?> */
function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

/** เรียกต้นไฟล์ที่รับ POST ถ้า token ไม่ตรงจะหยุดทันที */
function require_csrf(): void
{
    $token = $_POST['csrf_token'] ?? '';
    if (!is_string($token) || !hash_equals($_SESSION['csrf_token'] ?? '', $token)) {
        http_response_code(403);
        exit('คำขอไม่ถูกต้อง (CSRF) กรุณากลับไปโหลดหน้าใหม่แล้วลองอีกครั้ง');
    }
}

/* =====================================================
   ข้อความแจ้งเตือน (Flash Message)
   ===================================================== */

/** $type: success | danger | warning | info */
function set_flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'msg' => $message];
}

/** แสดงข้อความแจ้งเตือนแบบ Bootstrap แล้วล้างทิ้ง */
function render_flash(): void
{
    if (empty($_SESSION['flash'])) {
        return;
    }
    foreach ($_SESSION['flash'] as $f) {
        echo '<div class="alert alert-' . e($f['type']) . ' alert-dismissible fade show" role="alert">'
           . e($f['msg'])
           . '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>'
           . '</div>';
    }
    unset($_SESSION['flash']);
}

/* =====================================================
   วันที่ / จำนวนคืน / ราคา
   ===================================================== */

/** ตรวจว่าเป็นวันที่รูปแบบ YYYY-MM-DD ที่มีอยู่จริง */
function is_valid_date(string $date): bool
{
    $d = DateTime::createFromFormat('Y-m-d', $date);
    return $d && $d->format('Y-m-d') === $date;
}

/**
 * ตรวจวันที่เข้าพัก/ออก
 * @return string|null ข้อความ error หรือ null ถ้าถูกต้อง
 */
function validate_stay_dates(string $check_in, string $check_out): ?string
{
    if (!is_valid_date($check_in) || !is_valid_date($check_out)) {
        return 'รูปแบบวันที่ไม่ถูกต้อง';
    }
    if ($check_in < date('Y-m-d')) {
        return 'ไม่สามารถเลือกวันเข้าพักย้อนหลังได้';
    }
    if ($check_out <= $check_in) {
        return 'วันที่ออกต้องหลังวันที่เข้าพักอย่างน้อย 1 วัน';
    }
    if (calc_nights($check_in, $check_out) > MAX_NIGHTS) {
        return 'จองได้สูงสุด ' . MAX_NIGHTS . ' คืนต่อครั้ง';
    }
    return null;
}

function calc_nights(string $check_in, string $check_out): int
{
    return (int)(new DateTime($check_in))->diff(new DateTime($check_out))->days;
}

function calc_total(float $price_per_night, int $nights): float
{
    return round($price_per_night * $nights, 2);
}

/* =====================================================
   ตรวจห้องว่าง
   ห้องไม่ว่าง = มีการจองสถานะ pending / confirmed / checked_in ที่ช่วงวันทับกัน
   ช่วงทับกันเมื่อ: เข้าพักเดิม < วันออกใหม่  และ  ออกเดิม > วันเข้าใหม่
   (วันออกของคนเก่า = วันเข้าของคนใหม่ได้ ไม่ถือว่าทับ)
   ===================================================== */

function is_room_available(PDO $pdo, int $room_id, string $check_in, string $check_out, ?int $exclude_booking_id = null, bool $include_pending = true): bool
{
    // ตอนลูกค้าจอง: รายการรอยืนยันก็ถือว่าห้องไม่ว่าง / ตอนแอดมินยืนยัน: นับเฉพาะที่ยืนยันแล้ว
    $statuses = $include_pending ? "'pending','confirmed','checked_in'" : "'confirmed','checked_in'";
    $sql = "SELECT COUNT(*) FROM bookings
            WHERE room_id = ?
              AND status IN ($statuses)
              AND check_in < ? AND check_out > ?";
    $params = [$room_id, $check_out, $check_in];

    if ($exclude_booking_id !== null) {
        $sql .= ' AND id <> ?';
        $params[] = $exclude_booking_id;
    }

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return (int)$stmt->fetchColumn() === 0;
}

/**
 * ค้นหาห้องพัก (ใช้ทั้งหน้า rooms.php และตรวจห้องว่าง)
 * $filters: type_id, min_price, max_price, guests
 * ถ้าส่ง $check_in และ $check_out จะกรองเฉพาะห้องที่ว่างในช่วงนั้น
 * ห้องที่ปิดปรับปรุงจะไม่ถูกแสดงเสมอ
 */
function search_rooms(PDO $pdo, ?string $check_in = null, ?string $check_out = null, array $filters = []): array
{
    $sql = "SELECT r.*, t.name AS type_name, t.price_per_night, t.max_guests,
                   (SELECT image_path FROM room_images
                     WHERE room_id = r.id
                     ORDER BY is_cover DESC, id ASC LIMIT 1) AS cover_image
            FROM rooms r
            JOIN room_types t ON t.id = r.room_type_id
            WHERE r.status = 'available'";
    $params = [];

    if (!empty($filters['type_id'])) {
        $sql .= ' AND r.room_type_id = ?';
        $params[] = (int)$filters['type_id'];
    }
    if (isset($filters['min_price']) && $filters['min_price'] !== '') {
        $sql .= ' AND t.price_per_night >= ?';
        $params[] = (float)$filters['min_price'];
    }
    if (isset($filters['max_price']) && $filters['max_price'] !== '') {
        $sql .= ' AND t.price_per_night <= ?';
        $params[] = (float)$filters['max_price'];
    }
    if (!empty($filters['guests'])) {
        $sql .= ' AND t.max_guests >= ?';
        $params[] = (int)$filters['guests'];
    }
    if ($check_in && $check_out) {
        $sql .= " AND NOT EXISTS (
                    SELECT 1 FROM bookings b
                    WHERE b.room_id = r.id
                      AND b.status IN ('pending','confirmed','checked_in')
                      AND b.check_in < ? AND b.check_out > ?)";
        $params[] = $check_out;
        $params[] = $check_in;
    }

    $sql .= ' ORDER BY t.price_per_night ASC, r.room_number ASC';
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

/** สร้างรหัสการจองที่ไม่ซ้ำ เช่น BK261214A3F9C2 */
function generate_booking_code(PDO $pdo): string
{
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM bookings WHERE booking_code = ?');
    do {
        $code = 'BK' . date('ymd') . strtoupper(bin2hex(random_bytes(3)));
        $stmt->execute([$code]);
    } while ((int)$stmt->fetchColumn() > 0);
    return $code;
}

/** ลูกค้ายกเลิกได้เมื่อสถานะ pending/confirmed และยังเหลือเวลาก่อนวันเข้าพักตามเงื่อนไข */
function can_cancel_booking(array $booking): bool
{
    if (!in_array($booking['status'], ['pending', 'confirmed'], true)) {
        return false;
    }
    $days_left = (strtotime($booking['check_in']) - strtotime(date('Y-m-d'))) / 86400;
    return $days_left >= CANCEL_BEFORE_DAYS;
}

/* =====================================================
   อัปโหลดรูปภาพอย่างปลอดภัย
   ===================================================== */

/**
 * @param array  $file   ข้อมูลจาก $_FILES['ชื่อช่อง']
 * @param string $folder 'rooms' หรือ 'slips'
 * @param string $prefix คำนำหน้าชื่อไฟล์
 * @return array ['ok'=>bool, 'path'=>'uploads/rooms/xxx.jpg', 'error'=>'ข้อความ']
 */
function upload_image(array $file, string $folder, string $prefix = 'img'): array
{
    if (!in_array($folder, ['rooms', 'slips'], true)) {
        return ['ok' => false, 'path' => '', 'error' => 'โฟลเดอร์ปลายทางไม่ถูกต้อง'];
    }
    if (!isset($file['error']) || is_array($file['error'])) {
        return ['ok' => false, 'path' => '', 'error' => 'ข้อมูลไฟล์ไม่ถูกต้อง'];
    }
    if ($file['error'] === UPLOAD_ERR_NO_FILE) {
        return ['ok' => false, 'path' => '', 'error' => 'กรุณาเลือกไฟล์รูปภาพ'];
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'path' => '', 'error' => 'อัปโหลดไฟล์ไม่สำเร็จ (รหัส ' . (int)$file['error'] . ')'];
    }
    if ($file['size'] > MAX_UPLOAD_SIZE) {
        return ['ok' => false, 'path' => '', 'error' => 'ไฟล์ใหญ่เกิน ' . (MAX_UPLOAD_SIZE / 1024 / 1024) . ' MB'];
    }

    // ตรวจชนิดไฟล์จากเนื้อหาจริง ไม่เชื่อนามสกุลที่ผู้ใช้ส่งมา
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime  = $finfo->file($file['tmp_name']);
    if (!isset(ALLOWED_IMAGE_TYPES[$mime]) || @getimagesize($file['tmp_name']) === false) {
        return ['ok' => false, 'path' => '', 'error' => 'อนุญาตเฉพาะไฟล์ JPG, PNG หรือ WEBP เท่านั้น'];
    }

    $dir = ROOT_PATH . '/uploads/' . $folder . '/';
    if (!is_dir($dir) && !mkdir($dir, 0755, true)) {
        return ['ok' => false, 'path' => '', 'error' => 'ไม่สามารถสร้างโฟลเดอร์เก็บไฟล์ได้'];
    }

    // ตั้งชื่อใหม่แบบสุ่ม ป้องกันชื่อซ้ำและชื่ออันตราย
    $filename = $prefix . '_' . bin2hex(random_bytes(8)) . '.' . ALLOWED_IMAGE_TYPES[$mime];
    if (!move_uploaded_file($file['tmp_name'], $dir . $filename)) {
        return ['ok' => false, 'path' => '', 'error' => 'บันทึกไฟล์ไม่สำเร็จ'];
    }

    return ['ok' => true, 'path' => 'uploads/' . $folder . '/' . $filename, 'error' => ''];
}

/** ลบไฟล์ที่อัปโหลด (จำกัดเฉพาะในโฟลเดอร์ uploads/) */
function delete_upload(?string $path): void
{
    if (!$path || strpos($path, 'uploads/') !== 0 || strpos($path, '..') !== false) {
        return;
    }
    $full = ROOT_PATH . '/' . $path;
    if (is_file($full)) {
        @unlink($full);
    }
}

/** URL รูปภาพ ถ้าไม่มีรูปจะใช้รูปสำรอง */
function image_url(?string $path): string
{
    if ($path && is_file(ROOT_PATH . '/' . $path)) {
        return url($path);
    }
    return url('assets/images/no-image.jpg');
}

/* =====================================================
   แสดงผล: เงิน, วันที่, สถานะ
   ===================================================== */

function money($amount): string
{
    return number_format((float)$amount, 2) . ' บาท';
}

/** แปลง 2026-12-14 เป็น 14 ธ.ค. 2569 */
function thai_date(?string $date): string
{
    if (!$date) {
        return '-';
    }
    $months = ['', 'ม.ค.', 'ก.พ.', 'มี.ค.', 'เม.ย.', 'พ.ค.', 'มิ.ย.', 'ก.ค.', 'ส.ค.', 'ก.ย.', 'ต.ค.', 'พ.ย.', 'ธ.ค.'];
    $t = strtotime($date);
    return date('j', $t) . ' ' . $months[(int)date('n', $t)] . ' ' . (date('Y', $t) + 543);
}

const BOOKING_STATUS = [
    'pending'     => ['รอการยืนยัน',  'warning text-dark'],
    'confirmed'   => ['ยืนยันการจอง', 'success'],
    'checked_in'  => ['กำลังเข้าพัก', 'primary'],
    'checked_out' => ['เช็กเอาต์แล้ว', 'secondary'],
    'cancelled'   => ['ยกเลิกแล้ว',   'dark'],
    'rejected'    => ['ถูกปฏิเสธ',    'danger'],
];

const PAYMENT_STATUS = [
    'pending'  => ['รอตรวจสอบ',    'warning text-dark'],
    'verified' => ['ตรวจสอบแล้ว',  'success'],
    'rejected' => ['ไม่ผ่าน',      'danger'],
];

const ROOM_STATUS = [
    'available'   => ['ว่าง',        'success'],
    'maintenance' => ['ปิดปรับปรุง', 'secondary'],
];

/** แสดงป้ายสถานะ (Badge) เช่น status_badge(BOOKING_STATUS, 'pending') */
function status_badge(array $map, string $status): string
{
    [$label, $class] = $map[$status] ?? [$status, 'secondary'];
    return '<span class="badge bg-' . e($class) . '">' . e($label) . '</span>';
}
