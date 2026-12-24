<?php
/** รายการห้องพัก และลบห้อง */
require_once __DIR__ . '/../includes/auth.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $id = (int)($_POST['id'] ?? 0);
    $imgs = $pdo->prepare('SELECT image_path FROM room_images WHERE room_id = ?');
    $imgs->execute([$id]);
    $paths = $imgs->fetchAll(PDO::FETCH_COLUMN);
    try {
        $pdo->prepare('DELETE FROM rooms WHERE id = ?')->execute([$id]);
        array_map('delete_upload', $paths);
        set_flash('success', 'ลบห้องแล้ว');
    } catch (PDOException $e) {
        set_flash('danger', 'ลบไม่ได้ เพราะห้องนี้มีประวัติการจอง ให้เปลี่ยนเป็น "ปิดปรับปรุง" แทน');
    }
    redirect('admin/rooms.php');
}

$rooms = $pdo->query('SELECT r.*, t.name AS type_name, t.price_per_night FROM rooms r
    JOIN room_types t ON t.id = r.room_type_id ORDER BY r.room_number')->fetchAll();
$page_title = 'ห้องพัก';
include __DIR__ . '/includes/header.php';
?>
<div class="d-flex justify-content-between mb-3"><h2>ห้องพัก</h2><a class="btn btn-gold align-self-center" href="<?= url('admin/room_form.php') ?>">เพิ่มห้อง</a></div>
<div class="box-soft table-responsive"><table class="table align-middle mb-0">
    <tr><th>ห้อง</th><th>ประเภท</th><th>ชั้น</th><th>ราคา</th><th>สถานะ</th><th></th></tr>
    <?php foreach ($rooms as $r): ?>
    <tr>
        <td><?= e($r['room_number']) ?></td><td><?= e($r['type_name']) ?></td><td><?= (int)$r['floor'] ?></td>
        <td><?= e(money($r['price_per_night'])) ?></td><td><?= status_badge(ROOM_STATUS, $r['status']) ?></td>
        <td class="text-end">
            <a class="btn btn-sm btn-outline-gold" href="<?= url('admin/room_form.php?id=' . (int)$r['id']) ?>">แก้ไข / รูป</a>
            <form method="post" class="d-inline" onsubmit="return confirm('ลบห้องนี้?')">
                <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                <button class="btn btn-sm btn-outline-danger">ลบ</button>
            </form>
        </td>
    </tr>
    <?php endforeach; ?>
</table></div>
<?php include __DIR__ . '/includes/footer.php'; ?>
