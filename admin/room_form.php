<?php
/** เพิ่ม/แก้ไขห้อง และจัดการรูปภาพ */
require_once __DIR__ . '/../includes/auth.php';
require_admin();

$id = (int)($_GET['id'] ?? 0);
$room = ['room_number' => '', 'room_type_id' => 0, 'floor' => 1, 'description' => '', 'status' => 'available'];
if ($id) {
    $s = $pdo->prepare('SELECT * FROM rooms WHERE id = ?');
    $s->execute([$id]);
    $room = $s->fetch();
    if (!$room) {
        set_flash('danger', 'ไม่พบห้อง');
        redirect('admin/rooms.php');
    }
}
$types = $pdo->query('SELECT id, name FROM room_types ORDER BY price_per_night')->fetchAll();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'save') {
        $room['room_number']  = trim($_POST['room_number'] ?? '');
        $room['room_type_id'] = (int)($_POST['room_type_id'] ?? 0);
        $room['floor']        = (int)($_POST['floor'] ?? 0);
        $room['description']  = trim($_POST['description'] ?? '');
        $room['status']       = $_POST['status'] ?? '';
        if ($room['room_number'] === '' || mb_strlen($room['room_number']) > 10) $errors[] = 'เลขห้องต้องมี 1-10 ตัวอักษร';
        if (!in_array($room['room_type_id'], array_map('intval', array_column($types, 'id')), true)) $errors[] = 'กรุณาเลือกประเภทห้อง';
        if ($room['floor'] < 1 || $room['floor'] > 100) $errors[] = 'ชั้นต้องอยู่ระหว่าง 1-100';
        if (!isset(ROOM_STATUS[$room['status']])) $errors[] = 'สถานะไม่ถูกต้อง';
        if (!$errors) {
            $data = [$room['room_number'], $room['room_type_id'], $room['floor'], $room['description'], $room['status']];
            try {
                if ($id) {
                    $pdo->prepare('UPDATE rooms SET room_number=?, room_type_id=?, floor=?, description=?, status=? WHERE id=?')
                        ->execute([...$data, $id]);
                } else {
                    $pdo->prepare('INSERT INTO rooms (room_number, room_type_id, floor, description, status) VALUES (?,?,?,?,?)')
                        ->execute($data);
                    $id = (int)$pdo->lastInsertId();
                }
                set_flash('success', 'บันทึกห้องแล้ว');
                redirect('admin/room_form.php?id=' . $id);
            } catch (PDOException $e) {
                $errors[] = $e->getCode() === '23000' ? 'เลขห้องซ้ำ' : 'บันทึกไม่สำเร็จ';
            }
        }
    } elseif ($id && $action === 'upload') {
        $up = upload_image($_FILES['image'] ?? [], 'rooms', 'room');
        if ($up['ok']) {
            $s = $pdo->prepare('SELECT COUNT(*) FROM room_images WHERE room_id = ? AND is_cover = 1');
            $s->execute([$id]);
            $pdo->prepare('INSERT INTO room_images (room_id, image_path, is_cover) VALUES (?,?,?)')
                ->execute([$id, $up['path'], $s->fetchColumn() ? 0 : 1]);
            set_flash('success', 'อัปโหลดรูปแล้ว');
        } else {
            set_flash('danger', $up['error']);
        }
        redirect('admin/room_form.php?id=' . $id);
    } elseif ($id && ($action === 'cover' || $action === 'delete_image')) {
        $s = $pdo->prepare('SELECT * FROM room_images WHERE id = ? AND room_id = ?');
        $s->execute([(int)($_POST['image_id'] ?? 0), $id]);
        if ($img = $s->fetch()) {
            if ($action === 'cover') {
                $pdo->prepare('UPDATE room_images SET is_cover = (id = ?) WHERE room_id = ?')->execute([$img['id'], $id]);
            } else {
                $pdo->prepare('DELETE FROM room_images WHERE id = ?')->execute([$img['id']]);
                delete_upload($img['image_path']);
            }
        }
        redirect('admin/room_form.php?id=' . $id);
    }
}

$images = [];
if ($id) {
    $s = $pdo->prepare('SELECT * FROM room_images WHERE room_id = ? ORDER BY is_cover DESC, id');
    $s->execute([$id]);
    $images = $s->fetchAll();
}
$page_title = $id ? 'แก้ไขห้อง' : 'เพิ่มห้อง';
include __DIR__ . '/includes/header.php';
?>
<h2 class="mb-3"><?= e($page_title) ?></h2>
<?php foreach ($errors as $err): ?><div class="alert alert-danger"><?= e($err) ?></div><?php endforeach; ?>
<div class="row g-3">
<div class="col-lg-6"><form method="post" class="box-soft">
    <?= csrf_field() ?><input type="hidden" name="action" value="save">
    <label class="form-label">เลขห้อง</label><input class="form-control mb-2" name="room_number" maxlength="10" required value="<?= e($room['room_number']) ?>">
    <label class="form-label">ประเภท</label><select class="form-select mb-2" name="room_type_id">
        <?php foreach ($types as $t): ?><option value="<?= (int)$t['id'] ?>" <?= (int)$room['room_type_id'] === (int)$t['id'] ? 'selected' : '' ?>><?= e($t['name']) ?></option><?php endforeach; ?>
    </select>
    <label class="form-label">ชั้น</label><input class="form-control mb-2" type="number" name="floor" min="1" max="100" value="<?= (int)$room['floor'] ?>">
    <label class="form-label">รายละเอียด</label><textarea class="form-control mb-2" name="description" rows="3"><?= e($room['description']) ?></textarea>
    <label class="form-label">สถานะ</label><select class="form-select mb-3" name="status">
        <option value="available" <?= $room['status'] === 'available' ? 'selected' : '' ?>>เปิดให้จอง</option>
        <option value="maintenance" <?= $room['status'] === 'maintenance' ? 'selected' : '' ?>>ปิดปรับปรุง</option>
    </select>
    <button class="btn btn-gold">บันทึก</button>
</form></div>
<div class="col-lg-6"><div class="box-soft">
    <h5>รูปภาพ</h5>
    <?php if (!$id): ?><p class="text-muted">บันทึกห้องก่อน จึงจะเพิ่มรูปได้</p>
    <?php else: ?>
    <form method="post" enctype="multipart/form-data" class="d-flex gap-2 mb-3">
        <?= csrf_field() ?><input type="hidden" name="action" value="upload">
        <input class="form-control" type="file" name="image" accept="image/jpeg,image/png,image/webp" required>
        <button class="btn btn-gold">อัปโหลด</button>
    </form>
    <div class="row g-2">
        <?php foreach ($images as $img): ?>
        <div class="col-6">
            <img src="<?= e(image_url($img['image_path'])) ?>" class="img-fluid rounded" alt="">
            <form method="post" class="mt-1">
                <?= csrf_field() ?><input type="hidden" name="image_id" value="<?= (int)$img['id'] ?>">
                <?php if ($img['is_cover']): ?><span class="badge bg-success">รูปปก</span>
                <?php else: ?><button class="btn btn-sm btn-outline-gold" name="action" value="cover">ตั้งเป็นปก</button><?php endif; ?>
                <button class="btn btn-sm btn-outline-danger" name="action" value="delete_image">ลบ</button>
            </form>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
</div></div>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
