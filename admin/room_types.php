<?php
/** จัดการประเภทห้องและราคา */
require_once __DIR__ . '/../includes/auth.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $id = (int)($_POST['id'] ?? 0);
    try {
        if (($_POST['action'] ?? '') === 'delete') {
            $pdo->prepare('DELETE FROM room_types WHERE id = ?')->execute([$id]);
            set_flash('success', 'ลบประเภทห้องแล้ว');
        } else {
            $name  = trim($_POST['name'] ?? '');
            $price = $_POST['price_per_night'] ?? '';
            $max   = (int)($_POST['max_guests'] ?? 0);
            $desc  = trim($_POST['description'] ?? '');
            if ($name === '' || mb_strlen($name) > 50 || !is_numeric($price) || $price <= 0 || $price > 1000000 || $max < 1 || $max > 10) {
                set_flash('danger', 'ข้อมูลไม่ถูกต้อง (ราคาต้องมากกว่า 0, ผู้เข้าพัก 1-10)');
            } else {
                if ($id) {
                    $pdo->prepare('UPDATE room_types SET name=?, price_per_night=?, max_guests=?, description=? WHERE id=?')
                        ->execute([$name, $price, $max, $desc, $id]);
                } else {
                    $pdo->prepare('INSERT INTO room_types (name, price_per_night, max_guests, description) VALUES (?,?,?,?)')
                        ->execute([$name, $price, $max, $desc]);
                }
                set_flash('success', 'บันทึกแล้ว');
            }
        }
    } catch (PDOException $e) {
        set_flash('danger', 'ทำรายการไม่ได้ (ชื่อซ้ำ หรือยังมีห้องใช้ประเภทนี้อยู่)');
    }
    redirect('admin/room_types.php');
}

$types = $pdo->query('SELECT * FROM room_types ORDER BY price_per_night')->fetchAll();
$types[] = ['id' => 0, 'name' => '', 'price_per_night' => '', 'max_guests' => 2, 'description' => ''];
$page_title = 'ประเภทห้อง';
include __DIR__ . '/includes/header.php';
?>
<h2 class="mb-3">ประเภทห้องและราคา</h2>
<?php foreach ($types as $t): ?>
<form method="post" class="box-soft row g-2 mb-3 mx-0">
    <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$t['id'] ?>">
    <div class="col-md-3"><label class="form-label"><?= $t['id'] ? 'ชื่อ' : 'เพิ่มประเภทใหม่' ?></label><input class="form-control" name="name" maxlength="50" required value="<?= e($t['name']) ?>"></div>
    <div class="col-md-2"><label class="form-label">ราคา/คืน</label><input class="form-control" type="number" step="0.01" min="1" name="price_per_night" required value="<?= e($t['price_per_night']) ?>"></div>
    <div class="col-md-2"><label class="form-label">ผู้เข้าพักสูงสุด</label><input class="form-control" type="number" min="1" max="10" name="max_guests" required value="<?= (int)$t['max_guests'] ?>"></div>
    <div class="col-md-5"><label class="form-label">รายละเอียด</label><textarea class="form-control" name="description" rows="2"><?= e($t['description']) ?></textarea></div>
    <div class="col-12"><button class="btn btn-gold btn-sm" name="action" value="save">บันทึก</button>
    <?php if ($t['id']): ?><button class="btn btn-outline-danger btn-sm" name="action" value="delete" onclick="return confirm('ลบประเภทนี้?')">ลบ</button><?php endif; ?></div>
</form>
<?php endforeach; ?>
<?php include __DIR__ . '/includes/footer.php'; ?>
