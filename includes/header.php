<?php
/**
 * ไฟล์: includes/header.php
 * หน้าที่: ส่วนหัวของหน้าเว็บฝั่งผู้ใช้ (<head>, เมนูนำทาง, ข้อความแจ้งเตือน)
 *
 * วิธีใช้ในแต่ละหน้า:
 *   require_once __DIR__ . '/includes/auth.php';   // ทำ logic / redirect ก่อน
 *   $page_title = 'ชื่อหน้า';
 *   include __DIR__ . '/includes/header.php';
 *   ... เนื้อหาหน้า ...
 *   include __DIR__ . '/includes/footer.php';
 */

require_once __DIR__ . '/auth.php';

$page_title   = $page_title ?? 'หน้าแรก';
$current_page = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($page_title) ?> | <?= e(SITE_NAME) ?></title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@500;600;700&family=Prompt:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link href="<?= url('assets/css/style.css') ?>" rel="stylesheet">
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-dark navbar-hotel sticky-top">
    <div class="container">
        <a class="navbar-brand" href="<?= url('index.php') ?>"><?= e(SITE_NAME) ?></a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav"
                aria-controls="mainNav" aria-expanded="false" aria-label="เปิดเมนู">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="mainNav">
            <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                <li class="nav-item">
                    <a class="nav-link <?= $current_page === 'index.php' ? 'active' : '' ?>" href="<?= url('index.php') ?>">หน้าแรก</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= in_array($current_page, ['rooms.php', 'room_detail.php'], true) ? 'active' : '' ?>" href="<?= url('rooms.php') ?>">ห้องพัก</a>
                </li>
                <?php if (is_user_logged_in()): ?>
                <li class="nav-item">
                    <a class="nav-link <?= in_array($current_page, ['my_bookings.php', 'booking_detail.php', 'payment.php'], true) ? 'active' : '' ?>" href="<?= url('my_bookings.php') ?>">การจองของฉัน</a>
                </li>
                <?php endif; ?>
            </ul>

            <ul class="navbar-nav align-items-lg-center gap-lg-2">
                <?php if (is_user_logged_in()): ?>
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                        <i class="bi bi-person-circle me-1"></i><?= e($_SESSION['user_name'] ?? 'สมาชิก') ?>
                    </a>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><a class="dropdown-item" href="<?= url('profile.php') ?>">ข้อมูลส่วนตัว</a></li>
                        <li><a class="dropdown-item" href="<?= url('my_bookings.php') ?>">ประวัติการจอง</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li>
                            <form action="<?= url('logout.php') ?>" method="post" class="m-0">
                                <?= csrf_field() ?>
                                <button type="submit" class="dropdown-item text-danger">ออกจากระบบ</button>
                            </form>
                        </li>
                    </ul>
                </li>
                <?php else: ?>
                <li class="nav-item">
                    <a class="nav-link" href="<?= url('login.php') ?>">เข้าสู่ระบบ</a>
                </li>
                <li class="nav-item">
                    <a class="btn btn-gold btn-sm px-3" href="<?= url('register.php') ?>">สมัครสมาชิก</a>
                </li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</nav>

<?php if (!empty($_SESSION['flash'])): ?>
<div class="container mt-3">
    <?php render_flash(); ?>
</div>
<?php endif; ?>
