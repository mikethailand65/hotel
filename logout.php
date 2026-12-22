<?php
/**
 * ไฟล์: logout.php
 * หน้าที่: ออกจากระบบของสมาชิก
 * รับเฉพาะ POST พร้อม CSRF Token (ปุ่มออกจากระบบในเมนูเป็นฟอร์ม POST)
 * เพื่อไม่ให้ใครหลอกให้ผู้ใช้กดลิงก์แล้วถูกออกจากระบบโดยไม่ตั้งใจ
 */

require_once __DIR__ . '/includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('index.php');
}

require_csrf();
logout_user();
set_flash('success', 'ออกจากระบบเรียบร้อยแล้ว');
redirect('login.php');
