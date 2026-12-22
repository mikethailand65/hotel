<?php
/**
 * ไฟล์: config/database.php
 * หน้าที่: ตั้งค่าระบบ, เริ่ม Session และเชื่อมต่อฐานข้อมูล MySQL ด้วย PDO
 * ทุกหน้าจะเรียกไฟล์นี้ผ่าน includes/functions.php อีกที
 */

// ---------- ตั้งค่าฐานข้อมูล (XAMPP ค่าเริ่มต้น) ----------
define('DB_HOST', 'localhost');
define('DB_NAME', 'hotel_booking');
define('DB_USER', 'root');
define('DB_PASS', '');            // XAMPP ค่าเริ่มต้นไม่มีรหัสผ่าน

// ---------- ตั้งค่าเว็บไซต์ ----------
// ชื่อโฟลเดอร์ใน htdocs ถ้าเปลี่ยนชื่อโฟลเดอร์ ต้องแก้ตรงนี้ด้วย
define('BASE_URL', '/hotel_booking');
define('SITE_NAME', 'Aurum Hotel');

// ---------- ตำแหน่งโฟลเดอร์และเงื่อนไขการอัปโหลด ----------
define('ROOT_PATH', dirname(__DIR__));
define('MAX_UPLOAD_SIZE', 3 * 1024 * 1024);   // 3 MB
define('ALLOWED_IMAGE_TYPES', [
    'image/jpeg' => 'jpg',
    'image/png'  => 'png',
    'image/webp' => 'webp',
]);

// ---------- เงื่อนไขการจอง ----------
define('MAX_NIGHTS', 30);          // จองได้สูงสุดกี่คืน
define('CANCEL_BEFORE_DAYS', 1);   // ยกเลิกได้ก่อนวันเข้าพักอย่างน้อยกี่วัน

date_default_timezone_set('Asia/Bangkok');

// ---------- เริ่ม Session อย่างปลอดภัย ----------
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

// ---------- เชื่อมต่อฐานข้อมูลด้วย PDO ----------
try {
    $pdo = new PDO(
        'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,   // ให้แจ้ง error เป็น Exception
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,                    // ใช้ Prepared Statements จริง
        ]
    );
} catch (PDOException $e) {
    error_log('DB connection failed: ' . $e->getMessage());
    http_response_code(500);
    exit('ไม่สามารถเชื่อมต่อฐานข้อมูลได้ กรุณาตรวจสอบว่าเปิด MySQL ใน XAMPP และนำเข้า database.sql แล้ว');
}
