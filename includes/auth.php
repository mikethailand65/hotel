<?php
/**
 * ไฟล์: includes/auth.php
 * หน้าที่: ตรวจสอบการเข้าสู่ระบบและแยกสิทธิ์ User / Admin
 *
 * หลักการ: เก็บ Session คนละคีย์
 *   - ผู้ใช้ทั่วไป  ใช้ $_SESSION['user_id']
 *   - ผู้ดูแลระบบ   ใช้ $_SESSION['admin_id']
 * ดังนั้นการล็อกอินเป็นสมาชิก จะเข้าหน้า Admin ไม่ได้
 *
 * วิธีใช้:
 *   หน้าฝั่งผู้ใช้ที่ต้องล็อกอิน:  require_once 'includes/auth.php'; require_user();
 *   หน้าฝั่งแอดมิน:               require_once '../includes/auth.php'; require_admin();
 */

require_once __DIR__ . '/functions.php';

/* =====================================================
   ฝั่งผู้ใช้ (User)
   ===================================================== */

function is_user_logged_in(): bool
{
    return !empty($_SESSION['user_id']);
}

function current_user_id(): ?int
{
    return is_user_logged_in() ? (int)$_SESSION['user_id'] : null;
}

/** ดึงข้อมูลสมาชิกที่ล็อกอินอยู่จากฐานข้อมูล (ถ้าบัญชีถูกลบ จะออกจากระบบให้อัตโนมัติ) */
function current_user(PDO $pdo): ?array
{
    if (!is_user_logged_in()) {
        return null;
    }
    $stmt = $pdo->prepare('SELECT id, fullname, email, phone, address, created_at FROM users WHERE id = ?');
    $stmt->execute([current_user_id()]);
    $user = $stmt->fetch();
    if (!$user) {
        logout_user();
        return null;
    }
    return $user;
}

/** บันทึกการล็อกอินของสมาชิก (เปลี่ยน session id กัน Session Fixation) */
function login_user(array $user): void
{
    session_regenerate_id(true);
    $_SESSION['user_id']   = (int)$user['id'];
    $_SESSION['user_name'] = $user['fullname'];
}

function logout_user(): void
{
    unset($_SESSION['user_id'], $_SESSION['user_name']);
    session_regenerate_id(true);
}

/** บังคับให้ล็อกอินก่อนเข้าหน้านี้ ถ้ายังไม่ล็อกอินจะส่งไป login.php แล้วกลับมาหน้าเดิม */
function require_user(): void
{
    if (!is_user_logged_in()) {
        $target = basename($_SERVER['PHP_SELF']);
        if (!empty($_SERVER['QUERY_STRING'])) {
            $target .= '?' . $_SERVER['QUERY_STRING'];
        }
        set_flash('warning', 'กรุณาเข้าสู่ระบบก่อนใช้งานส่วนนี้');
        redirect('login.php?redirect=' . urlencode($target));
    }
}

/**
 * ตรวจปลายทางหลังล็อกอิน ยอมรับเฉพาะหน้า .php ภายในเว็บ
 * ป้องกัน Open Redirect (เช่น ?redirect=http://เว็บอันตราย)
 */
function safe_redirect_target(?string $target, string $default = 'index.php'): string
{
    if ($target && preg_match('/^[A-Za-z0-9_]+\.php(\?[A-Za-z0-9_=&%.\-]*)?$/', $target)) {
        return $target;
    }
    return $default;
}

/* =====================================================
   ฝั่งผู้ดูแลระบบ (Admin)
   ===================================================== */

function is_admin_logged_in(): bool
{
    return !empty($_SESSION['admin_id']);
}

function current_admin_id(): ?int
{
    return is_admin_logged_in() ? (int)$_SESSION['admin_id'] : null;
}

function login_admin(array $admin): void
{
    session_regenerate_id(true);
    $_SESSION['admin_id']   = (int)$admin['id'];
    $_SESSION['admin_name'] = $admin['fullname'];
}

function logout_admin(): void
{
    unset($_SESSION['admin_id'], $_SESSION['admin_name']);
    session_regenerate_id(true);
}

/** บังคับเป็นแอดมินก่อนเข้าหน้านี้ ถ้าไม่ใช่จะถูกส่งไป admin/login.php */
function require_admin(): void
{
    if (!is_admin_logged_in()) {
        set_flash('warning', 'กรุณาเข้าสู่ระบบผู้ดูแลระบบ');
        redirect('admin/login.php');
    }
}
