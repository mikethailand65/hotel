<?php
/**
 * ไฟล์: login.php
 * หน้าที่: เข้าสู่ระบบของสมาชิก (ตรวจรหัสผ่านด้วย password_verify)
 * มีระบบหน่วงเวลาเบื้องต้น: ใส่รหัสผิด 5 ครั้ง ล็อก 5 นาที
 */

require_once __DIR__ . '/includes/auth.php';

if (is_user_logged_in()) {
    redirect('index.php');
}

const MAX_LOGIN_FAILS = 5;
const LOCK_SECONDS    = 300;

$errors   = [];
$old_email = '';
$redirect_to = safe_redirect_target($_POST['redirect'] ?? $_GET['redirect'] ?? null);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();

    $old_email = strtolower(trim($_POST['email'] ?? ''));
    $password  = $_POST['password'] ?? '';

    // ---------- ตรวจว่าถูกล็อกอยู่หรือไม่ ----------
    $lock_until = $_SESSION['login_lock_until'] ?? 0;
    if ($lock_until > time()) {
        $minutes = (int)ceil(($lock_until - time()) / 60);
        $errors[] = 'ใส่รหัสผ่านผิดหลายครั้งเกินไป กรุณารออีกประมาณ ' . $minutes . ' นาที';
    } elseif ($old_email === '' || $password === '') {
        $errors[] = 'กรุณากรอกอีเมลและรหัสผ่าน';
    } else {
        $stmt = $pdo->prepare('SELECT id, fullname, password FROM users WHERE email = ?');
        $stmt->execute([$old_email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            // ---------- สำเร็จ ----------
            unset($_SESSION['login_fails'], $_SESSION['login_lock_until']);

            // อัปเดต hash ให้ทันสมัยเสมอถ้าอัลกอริทึมเริ่มต้นเปลี่ยน
            if (password_needs_rehash($user['password'], PASSWORD_DEFAULT)) {
                $upd = $pdo->prepare('UPDATE users SET password = ? WHERE id = ?');
                $upd->execute([password_hash($password, PASSWORD_DEFAULT), $user['id']]);
            }

            login_user($user);
            set_flash('success', 'ยินดีต้อนรับคุณ ' . $user['fullname']);
            redirect($redirect_to);
        }

        // ---------- ไม่สำเร็จ ----------
        $_SESSION['login_fails'] = ($_SESSION['login_fails'] ?? 0) + 1;
        if ($_SESSION['login_fails'] >= MAX_LOGIN_FAILS) {
            $_SESSION['login_lock_until'] = time() + LOCK_SECONDS;
            $_SESSION['login_fails'] = 0;
            $errors[] = 'ใส่รหัสผ่านผิดหลายครั้งเกินไป ระบบล็อกการเข้าสู่ระบบ 5 นาที';
        } else {
            // ข้อความกลาง ๆ ไม่บอกว่าอีเมลหรือรหัสผ่านอันไหนผิด
            $errors[] = 'อีเมลหรือรหัสผ่านไม่ถูกต้อง';
        }
    }
}

$page_title = 'เข้าสู่ระบบ';
include __DIR__ . '/includes/header.php';
?>

<div class="container auth-wrapper">
    <div class="row justify-content-center w-100">
        <div class="col-md-7 col-lg-5">
            <div class="card auth-card">
                <div class="card-body p-4 p-md-5">
                    <h1 class="auth-title text-center mb-1">เข้าสู่ระบบ</h1>
                    <p class="auth-sub text-center mb-4">ยินดีต้อนรับกลับสู่ <?= e(SITE_NAME) ?></p>

                    <?php foreach ($errors as $err): ?>
                        <div class="alert alert-danger"><?= e($err) ?></div>
                    <?php endforeach; ?>

                    <form method="post" action="" novalidate>
                        <?= csrf_field() ?>
                        <input type="hidden" name="redirect" value="<?= e($redirect_to) ?>">

                        <div class="mb-3">
                            <label for="email" class="form-label">อีเมล</label>
                            <input type="email" id="email" name="email" class="form-control" required
                                   value="<?= e($old_email) ?>" autocomplete="email" autofocus>
                        </div>

                        <div class="mb-4">
                            <label for="password" class="form-label">รหัสผ่าน</label>
                            <div class="input-group">
                                <input type="password" id="password" name="password" class="form-control" required
                                       autocomplete="current-password">
                                <button type="button" class="btn btn-outline-gold" data-toggle-password="#password" aria-label="แสดงรหัสผ่าน">
                                    <i class="bi bi-eye"></i>
                                </button>
                            </div>
                        </div>

                        <button type="submit" class="btn btn-gold w-100 py-2">เข้าสู่ระบบ</button>
                    </form>

                    <p class="text-center mt-4 mb-0">
                        ยังไม่มีบัญชี? <a href="<?= url('register.php') ?>">สมัครสมาชิก</a>
                    </p>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
