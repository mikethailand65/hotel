<?php
/** เข้าสู่ระบบผู้ดูแล: ผิด 5 ครั้ง ล็อก 5 นาที */
require_once __DIR__ . '/../includes/auth.php';
if (is_admin_logged_in()) {
    redirect('admin/index.php');
}
$error = '';
$username = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $username = trim($_POST['username'] ?? '');
    if (($_SESSION['admin_lock_until'] ?? 0) > time()) {
        $error = 'ใส่รหัสผิดหลายครั้งเกินไป กรุณารอ 5 นาที';
    } else {
        $stmt = $pdo->prepare('SELECT * FROM admins WHERE username = ?');
        $stmt->execute([$username]);
        $admin = $stmt->fetch();
        if ($admin && password_verify($_POST['password'] ?? '', $admin['password'])) {
            unset($_SESSION['admin_fails'], $_SESSION['admin_lock_until']);
            login_admin($admin);
            redirect('admin/index.php');
        }
        $_SESSION['admin_fails'] = ($_SESSION['admin_fails'] ?? 0) + 1;
        if ($_SESSION['admin_fails'] >= 5) {
            $_SESSION['admin_lock_until'] = time() + 300;
            $_SESSION['admin_fails'] = 0;
        }
        $error = 'ชื่อผู้ใช้หรือรหัสผ่านไม่ถูกต้อง';
    }
}
$page_title = 'เข้าสู่ระบบ';
include __DIR__ . '/includes/header.php';
?>
<div class="row justify-content-center"><div class="col-md-6 col-lg-4"><div class="card auth-card"><div class="card-body p-4">
    <h1 class="auth-title text-center mb-3">ผู้ดูแลระบบ</h1>
    <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
    <form method="post">
        <?= csrf_field() ?>
        <label class="form-label" for="username">ชื่อผู้ใช้</label>
        <input class="form-control mb-3" id="username" name="username" value="<?= e($username) ?>" required autofocus>
        <label class="form-label" for="password">รหัสผ่าน</label>
        <input class="form-control mb-3" type="password" id="password" name="password" required>
        <button class="btn btn-gold w-100">เข้าสู่ระบบ</button>
    </form>
</div></div></div></div>
<?php include __DIR__ . '/includes/footer.php'; ?>
