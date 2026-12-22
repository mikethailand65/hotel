<?php
/**
 * ไฟล์: profile.php
 * หน้าที่: ให้สมาชิกแก้ไขข้อมูลส่วนตัว และเปลี่ยนรหัสผ่าน (ต้องล็อกอินก่อน)
 */

require_once __DIR__ . '/includes/auth.php';
require_user();

$user = current_user($pdo);
if (!$user) {
    redirect('login.php');
}

$profile_errors  = [];
$password_errors = [];
$old = [
    'fullname' => $user['fullname'],
    'email'    => $user['email'],
    'phone'    => $user['phone'],
    'address'  => (string)$user['address'],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = $_POST['action'] ?? '';

    /* ---------- แก้ไขข้อมูลส่วนตัว ---------- */
    if ($action === 'update_profile') {
        $old['fullname'] = trim($_POST['fullname'] ?? '');
        $old['email']    = strtolower(trim($_POST['email'] ?? ''));
        $old['phone']    = preg_replace('/[\s\-]/', '', trim($_POST['phone'] ?? ''));
        $old['address']  = trim($_POST['address'] ?? '');

        $len = mb_strlen($old['fullname']);
        if ($len < 2 || $len > 100) {
            $profile_errors['fullname'] = 'กรุณากรอกชื่อ-นามสกุล (2-100 ตัวอักษร)';
        }
        if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL) || strlen($old['email']) > 100) {
            $profile_errors['email'] = 'รูปแบบอีเมลไม่ถูกต้อง';
        }
        if (!preg_match('/^0\d{8,9}$/', $old['phone'])) {
            $profile_errors['phone'] = 'เบอร์โทรต้องเป็นตัวเลข 9-10 หลัก ขึ้นต้นด้วย 0';
        }
        if (mb_strlen($old['address']) > 500) {
            $profile_errors['address'] = 'ที่อยู่ยาวเกิน 500 ตัวอักษร';
        }

        if (!isset($profile_errors['email'])) {
            $stmt = $pdo->prepare('SELECT id FROM users WHERE email = ? AND id <> ?');
            $stmt->execute([$old['email'], $user['id']]);
            if ($stmt->fetch()) {
                $profile_errors['email'] = 'อีเมลนี้ถูกใช้งานโดยสมาชิกอื่นแล้ว';
            }
        }

        if (!$profile_errors) {
            try {
                $stmt = $pdo->prepare(
                    'UPDATE users SET fullname = ?, email = ?, phone = ?, address = ? WHERE id = ?'
                );
                $stmt->execute([
                    $old['fullname'], $old['email'], $old['phone'],
                    $old['address'] !== '' ? $old['address'] : null,
                    $user['id'],
                ]);
                $_SESSION['user_name'] = $old['fullname'];
                set_flash('success', 'บันทึกข้อมูลส่วนตัวเรียบร้อยแล้ว');
                redirect('profile.php');
            } catch (PDOException $e) {
                if ($e->getCode() === '23000') {
                    $profile_errors['email'] = 'อีเมลนี้ถูกใช้งานโดยสมาชิกอื่นแล้ว';
                } else {
                    error_log('Profile update error: ' . $e->getMessage());
                    set_flash('danger', 'เกิดข้อผิดพลาด ไม่สามารถบันทึกข้อมูลได้');
                }
            }
        }
    }

    /* ---------- เปลี่ยนรหัสผ่าน ---------- */
    if ($action === 'change_password') {
        $current = $_POST['current_password'] ?? '';
        $new     = $_POST['new_password'] ?? '';
        $confirm = $_POST['confirm_password'] ?? '';

        $stmt = $pdo->prepare('SELECT password FROM users WHERE id = ?');
        $stmt->execute([$user['id']]);
        $hash = (string)$stmt->fetchColumn();

        if (!password_verify($current, $hash)) {
            $password_errors['current_password'] = 'รหัสผ่านปัจจุบันไม่ถูกต้อง';
        }
        if (strlen($new) < 8 || strlen($new) > 72
            || !preg_match('/[A-Za-z]/', $new) || !preg_match('/\d/', $new)) {
            $password_errors['new_password'] = 'รหัสผ่านใหม่ต้องยาว 8-72 ตัวอักษร และมีทั้งตัวอักษรและตัวเลข';
        }
        if ($new !== $confirm) {
            $password_errors['confirm_password'] = 'การยืนยันรหัสผ่านไม่ตรงกัน';
        }

        if (!$password_errors) {
            $stmt = $pdo->prepare('UPDATE users SET password = ? WHERE id = ?');
            $stmt->execute([password_hash($new, PASSWORD_DEFAULT), $user['id']]);
            set_flash('success', 'เปลี่ยนรหัสผ่านเรียบร้อยแล้ว');
            redirect('profile.php');
        }
    }
}

$page_title = 'ข้อมูลส่วนตัว';
include __DIR__ . '/includes/header.php';
?>

<div class="container py-4">
    <div class="section-title mb-4">
        <h2>ข้อมูลส่วนตัว</h2>
        <span class="line"></span>
    </div>

    <div class="row justify-content-center g-4">
        <!-- ===== แก้ไขข้อมูล ===== -->
        <div class="col-lg-7">
            <div class="box-soft">
                <h5 class="mb-3">ข้อมูลสมาชิก</h5>
                <p class="small text-muted">สมัครสมาชิกเมื่อ <?= e(thai_date($user['created_at'])) ?></p>

                <form method="post" action="" novalidate>
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="update_profile">

                    <div class="mb-3">
                        <label for="fullname" class="form-label">ชื่อ-นามสกุล</label>
                        <input type="text" id="fullname" name="fullname" maxlength="100" required
                               class="form-control <?= isset($profile_errors['fullname']) ? 'is-invalid' : '' ?>"
                               value="<?= e($old['fullname']) ?>">
                        <div class="invalid-feedback"><?= e($profile_errors['fullname'] ?? '') ?></div>
                    </div>
                    <div class="mb-3">
                        <label for="email" class="form-label">อีเมล</label>
                        <input type="email" id="email" name="email" maxlength="100" required
                               class="form-control <?= isset($profile_errors['email']) ? 'is-invalid' : '' ?>"
                               value="<?= e($old['email']) ?>">
                        <div class="invalid-feedback"><?= e($profile_errors['email'] ?? '') ?></div>
                    </div>
                    <div class="mb-3">
                        <label for="phone" class="form-label">เบอร์โทรศัพท์</label>
                        <input type="tel" id="phone" name="phone" maxlength="12" required
                               class="form-control <?= isset($profile_errors['phone']) ? 'is-invalid' : '' ?>"
                               value="<?= e($old['phone']) ?>">
                        <div class="invalid-feedback"><?= e($profile_errors['phone'] ?? '') ?></div>
                    </div>
                    <div class="mb-3">
                        <label for="address" class="form-label">ที่อยู่ (ไม่บังคับ)</label>
                        <textarea id="address" name="address" rows="3" maxlength="500"
                                  class="form-control <?= isset($profile_errors['address']) ? 'is-invalid' : '' ?>"><?= e($old['address']) ?></textarea>
                        <div class="invalid-feedback"><?= e($profile_errors['address'] ?? '') ?></div>
                    </div>
                    <button type="submit" class="btn btn-gold px-4">บันทึกข้อมูล</button>
                </form>
            </div>
        </div>

        <!-- ===== เปลี่ยนรหัสผ่าน ===== -->
        <div class="col-lg-5">
            <div class="box-soft">
                <h5 class="mb-3">เปลี่ยนรหัสผ่าน</h5>
                <form method="post" action="" novalidate>
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="change_password">

                    <div class="mb-3">
                        <label for="current_password" class="form-label">รหัสผ่านปัจจุบัน</label>
                        <input type="password" id="current_password" name="current_password" required
                               class="form-control <?= isset($password_errors['current_password']) ? 'is-invalid' : '' ?>"
                               autocomplete="current-password">
                        <div class="invalid-feedback"><?= e($password_errors['current_password'] ?? '') ?></div>
                    </div>
                    <div class="mb-3">
                        <label for="new_password" class="form-label">รหัสผ่านใหม่</label>
                        <input type="password" id="new_password" name="new_password" required
                               class="form-control <?= isset($password_errors['new_password']) ? 'is-invalid' : '' ?>"
                               autocomplete="new-password">
                        <div class="invalid-feedback"><?= e($password_errors['new_password'] ?? '') ?></div>
                    </div>
                    <div class="mb-3">
                        <label for="confirm_password" class="form-label">ยืนยันรหัสผ่านใหม่</label>
                        <input type="password" id="confirm_password" name="confirm_password" required
                               class="form-control <?= isset($password_errors['confirm_password']) ? 'is-invalid' : '' ?>"
                               autocomplete="new-password">
                        <div class="invalid-feedback"><?= e($password_errors['confirm_password'] ?? '') ?></div>
                    </div>
                    <button type="submit" class="btn btn-brown px-4">เปลี่ยนรหัสผ่าน</button>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
