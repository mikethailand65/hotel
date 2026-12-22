<?php
/**
 * ไฟล์: register.php
 * หน้าที่: สมัครสมาชิกใหม่ (ตรวจข้อมูล, เข้ารหัสรหัสผ่านด้วย password_hash, บันทึกลงตาราง users)
 */

require_once __DIR__ . '/includes/auth.php';

// ล็อกอินอยู่แล้วไม่ต้องสมัครอีก
if (is_user_logged_in()) {
    redirect('index.php');
}

$errors = [];
$old = ['fullname' => '', 'email' => '', 'phone' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();

    $old['fullname'] = trim($_POST['fullname'] ?? '');
    $old['email']    = strtolower(trim($_POST['email'] ?? ''));
    $old['phone']    = preg_replace('/[\s\-]/', '', trim($_POST['phone'] ?? ''));
    $password        = $_POST['password'] ?? '';
    $confirm         = $_POST['confirm_password'] ?? '';

    // ---------- ตรวจสอบข้อมูล ----------
    $name_len = mb_strlen($old['fullname']);
    if ($name_len < 2 || $name_len > 100) {
        $errors['fullname'] = 'กรุณากรอกชื่อ-นามสกุล (2-100 ตัวอักษร)';
    }

    if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL) || strlen($old['email']) > 100) {
        $errors['email'] = 'รูปแบบอีเมลไม่ถูกต้อง';
    }

    if (!preg_match('/^0\d{8,9}$/', $old['phone'])) {
        $errors['phone'] = 'เบอร์โทรต้องเป็นตัวเลข 9-10 หลัก ขึ้นต้นด้วย 0';
    }

    if (strlen($password) < 8 || strlen($password) > 72
        || !preg_match('/[A-Za-z]/', $password) || !preg_match('/\d/', $password)) {
        $errors['password'] = 'รหัสผ่านต้องยาว 8-72 ตัวอักษร และมีทั้งตัวอักษรและตัวเลข';
    }

    if ($password !== $confirm) {
        $errors['confirm_password'] = 'การยืนยันรหัสผ่านไม่ตรงกัน';
    }

    // ---------- ตรวจอีเมลซ้ำ ----------
    if (!isset($errors['email'])) {
        $stmt = $pdo->prepare('SELECT id FROM users WHERE email = ?');
        $stmt->execute([$old['email']]);
        if ($stmt->fetch()) {
            $errors['email'] = 'อีเมลนี้ถูกใช้สมัครสมาชิกแล้ว';
        }
    }

    // ---------- บันทึกลงฐานข้อมูล ----------
    if (!$errors) {
        try {
            $stmt = $pdo->prepare(
                'INSERT INTO users (fullname, email, phone, password) VALUES (?, ?, ?, ?)'
            );
            $stmt->execute([
                $old['fullname'],
                $old['email'],
                $old['phone'],
                password_hash($password, PASSWORD_DEFAULT),
            ]);
            set_flash('success', 'สมัครสมาชิกสำเร็จ กรุณาเข้าสู่ระบบ');
            redirect('login.php');
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {      // อีเมลซ้ำ (กรณีสมัครพร้อมกัน)
                $errors['email'] = 'อีเมลนี้ถูกใช้สมัครสมาชิกแล้ว';
            } else {
                error_log('Register error: ' . $e->getMessage());
                set_flash('danger', 'เกิดข้อผิดพลาด ไม่สามารถสมัครสมาชิกได้ กรุณาลองใหม่');
            }
        }
    }
}

$page_title = 'สมัครสมาชิก';
include __DIR__ . '/includes/header.php';
?>

<div class="container auth-wrapper">
    <div class="row justify-content-center w-100">
        <div class="col-md-8 col-lg-6">
            <div class="card auth-card">
                <div class="card-body p-4 p-md-5">
                    <h1 class="auth-title text-center mb-1">สมัครสมาชิก</h1>
                    <p class="auth-sub text-center mb-4">สร้างบัญชีเพื่อจองห้องพักกับเรา</p>

                    <form method="post" action="" novalidate>
                        <?= csrf_field() ?>

                        <div class="mb-3">
                            <label for="fullname" class="form-label">ชื่อ-นามสกุล</label>
                            <input type="text" id="fullname" name="fullname" maxlength="100" required
                                   class="form-control <?= isset($errors['fullname']) ? 'is-invalid' : '' ?>"
                                   value="<?= e($old['fullname']) ?>">
                            <div class="invalid-feedback"><?= e($errors['fullname'] ?? '') ?></div>
                        </div>

                        <div class="mb-3">
                            <label for="email" class="form-label">อีเมล</label>
                            <input type="email" id="email" name="email" maxlength="100" required
                                   class="form-control <?= isset($errors['email']) ? 'is-invalid' : '' ?>"
                                   value="<?= e($old['email']) ?>">
                            <div class="invalid-feedback"><?= e($errors['email'] ?? '') ?></div>
                        </div>

                        <div class="mb-3">
                            <label for="phone" class="form-label">เบอร์โทรศัพท์</label>
                            <input type="tel" id="phone" name="phone" maxlength="12" required placeholder="0812345678"
                                   class="form-control <?= isset($errors['phone']) ? 'is-invalid' : '' ?>"
                                   value="<?= e($old['phone']) ?>">
                            <div class="invalid-feedback"><?= e($errors['phone'] ?? '') ?></div>
                        </div>

                        <div class="mb-3">
                            <label for="password" class="form-label">รหัสผ่าน</label>
                            <div class="input-group has-validation">
                                <input type="password" id="password" name="password" required
                                       class="form-control <?= isset($errors['password']) ? 'is-invalid' : '' ?>"
                                       autocomplete="new-password">
                                <button type="button" class="btn btn-outline-gold" data-toggle-password="#password" aria-label="แสดงรหัสผ่าน">
                                    <i class="bi bi-eye"></i>
                                </button>
                                <div class="invalid-feedback"><?= e($errors['password'] ?? '') ?></div>
                            </div>
                            <div class="form-text">อย่างน้อย 8 ตัวอักษร มีทั้งตัวอักษรและตัวเลข</div>
                        </div>

                        <div class="mb-4">
                            <label for="confirm_password" class="form-label">ยืนยันรหัสผ่าน</label>
                            <input type="password" id="confirm_password" name="confirm_password" required
                                   class="form-control <?= isset($errors['confirm_password']) ? 'is-invalid' : '' ?>"
                                   autocomplete="new-password">
                            <div class="invalid-feedback"><?= e($errors['confirm_password'] ?? '') ?></div>
                        </div>

                        <button type="submit" class="btn btn-gold w-100 py-2">สมัครสมาชิก</button>
                    </form>

                    <p class="text-center mt-4 mb-0">
                        มีบัญชีอยู่แล้ว? <a href="<?= url('login.php') ?>">เข้าสู่ระบบ</a>
                    </p>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
