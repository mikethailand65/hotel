<?php
/** ส่วนหัวฝั่งผู้ดูแลระบบ */
require_once __DIR__ . '/../../includes/auth.php';
$page_title = $page_title ?? 'ผู้ดูแลระบบ';
$current    = basename($_SERVER['PHP_SELF']);
$menu = [
    'index.php'      => ['ภาพรวม', ['index.php']],
    'bookings.php'   => ['การจอง', ['bookings.php', 'booking_view.php']],
    'rooms.php'      => ['ห้องพัก', ['rooms.php', 'room_form.php']],
    'room_types.php' => ['ประเภทห้อง', ['room_types.php']],
    'users.php'      => ['สมาชิก', ['users.php']],
];
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($page_title) ?> | Admin <?= e(SITE_NAME) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@600;700&family=Prompt:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link href="<?= url('assets/css/style.css') ?>" rel="stylesheet">
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark navbar-hotel">
    <div class="container">
        <a class="navbar-brand" href="<?= url('admin/index.php') ?>"><?= e(SITE_NAME) ?> Admin</a>
        <?php if (is_admin_logged_in()): ?>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#adminNav" aria-label="เปิดเมนู"><span class="navbar-toggler-icon"></span></button>
        <div class="collapse navbar-collapse" id="adminNav">
            <ul class="navbar-nav me-auto">
                <?php foreach ($menu as $file => [$label, $pages]): ?>
                <li class="nav-item"><a class="nav-link <?= in_array($current, $pages, true) ? 'active' : '' ?>" href="<?= url('admin/' . $file) ?>"><?= e($label) ?></a></li>
                <?php endforeach; ?>
            </ul>
            <form method="post" action="<?= url('admin/logout.php') ?>" class="d-flex align-items-center gap-2 m-0">
                <?= csrf_field() ?>
                <span class="text-light small"><?= e($_SESSION['admin_name'] ?? '') ?></span>
                <button class="btn btn-sm btn-gold">ออกจากระบบ</button>
            </form>
        </div>
        <?php endif; ?>
    </div>
</nav>
<main class="container py-4">
<?php render_flash(); ?>
