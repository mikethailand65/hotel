<?php
/**
 * ไฟล์: index.php
 * หน้าที่: หน้าแรก - แสดงฟอร์มค้นหาห้องว่าง, ประเภทห้องพักจากฐานข้อมูล, ข้อมูลโรงแรม
 */

require_once __DIR__ . '/includes/auth.php';

// ดึงประเภทห้อง พร้อมจำนวนห้องที่เปิดให้จอง และรูปปกของห้องแรกในประเภทนั้น
$types = $pdo->query(
    "SELECT t.*,
            (SELECT COUNT(*) FROM rooms r
              WHERE r.room_type_id = t.id AND r.status = 'available') AS room_count,
            (SELECT ri.image_path FROM room_images ri
               JOIN rooms r ON r.id = ri.room_id
              WHERE r.room_type_id = t.id
              ORDER BY ri.is_cover DESC, ri.id ASC LIMIT 1) AS cover_image
       FROM room_types t
      ORDER BY t.price_per_night ASC"
)->fetchAll();

$today = date('Y-m-d');
$page_title = 'หน้าแรก';
include __DIR__ . '/includes/header.php';
?>

<!-- ===== Hero ===== -->
<section class="hero">
    <div class="container">
        <p class="text-uppercase mb-2" style="letter-spacing:.3em;color:var(--gold);">Luxury Stay</p>
        <h1 class="mb-3">พักผ่อนอย่างสงบ<br>ในบรรยากาศอบอุ่น</h1>
        <p class="mb-4">ห้องพักสไตล์มินิมอลลักชัวรี่ ตกแต่งด้วยโทนน้ำตาลและครีม พร้อมบริการระดับพรีเมียม</p>
        <a href="<?= url('rooms.php') ?>" class="btn btn-gold btn-lg px-5">ดูห้องพักทั้งหมด</a>
    </div>
</section>

<!-- ===== ฟอร์มค้นหาห้องว่าง ===== -->
<div class="container" style="margin-top:-3rem; position:relative; z-index:2;">
    <div class="box-soft">
        <form method="get" action="<?= url('rooms.php') ?>" class="row g-3 align-items-end">
            <div class="col-md-3">
                <label for="check_in" class="form-label">วันที่เข้าพัก</label>
                <input type="date" id="check_in" name="check_in" class="form-control" min="<?= e($today) ?>" required>
            </div>
            <div class="col-md-3">
                <label for="check_out" class="form-label">วันที่ออก</label>
                <input type="date" id="check_out" name="check_out" class="form-control" min="<?= e($today) ?>" required>
            </div>
            <div class="col-md-2">
                <label for="guests" class="form-label">ผู้เข้าพัก</label>
                <select id="guests" name="guests" class="form-select">
                    <?php for ($i = 1; $i <= 4; $i++): ?>
                        <option value="<?= $i ?>" <?= $i === 2 ? 'selected' : '' ?>><?= $i ?> ท่าน</option>
                    <?php endfor; ?>
                </select>
            </div>
            <div class="col-md-2">
                <label for="type_id" class="form-label">ประเภทห้อง</label>
                <select id="type_id" name="type_id" class="form-select">
                    <option value="">ทุกประเภท</option>
                    <?php foreach ($types as $t): ?>
                        <option value="<?= (int)$t['id'] ?>"><?= e($t['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <button type="submit" class="btn btn-gold w-100"><i class="bi bi-search me-1"></i>ค้นหาห้องว่าง</button>
            </div>
        </form>
    </div>
</div>

<!-- ===== ประเภทห้องพัก ===== -->
<section class="container py-5 mt-4">
    <div class="section-title">
        <h2>ประเภทห้องพัก</h2>
        <span class="line"></span>
    </div>

    <?php if (!$types): ?>
        <div class="alert alert-info text-center">ยังไม่มีข้อมูลประเภทห้องพัก</div>
    <?php else: ?>
    <div class="row g-4">
        <?php foreach ($types as $t): ?>
        <div class="col-md-6 col-lg-3">
            <div class="room-card d-flex flex-column">
                <img src="<?= e(image_url($t['cover_image'])) ?>" alt="<?= e($t['name']) ?>">
                <div class="p-3 d-flex flex-column flex-grow-1">
                    <h5 class="mb-1"><?= e($t['name']) ?></h5>
                    <p class="small text-muted mb-2">
                        <i class="bi bi-people me-1"></i>สูงสุด <?= (int)$t['max_guests'] ?> ท่าน
                        &middot; ว่างให้จอง <?= (int)$t['room_count'] ?> ห้อง
                    </p>
                    <p class="small flex-grow-1"><?= e(mb_strimwidth((string)$t['description'], 0, 90, '...')) ?></p>
                    <div class="room-price mb-2">เริ่มต้น <?= number_format((float)$t['price_per_night']) ?> บาท / คืน</div>
                    <a href="<?= url('rooms.php?type_id=' . (int)$t['id']) ?>" class="btn btn-outline-gold">ดูห้องประเภทนี้</a>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
</section>

<!-- ===== เกี่ยวกับโรงแรม ===== -->
<section class="py-5" id="about" style="background:#fff;">
    <div class="container">
        <div class="row g-5 align-items-center">
            <div class="col-lg-6">
                <h2 class="mb-3">เกี่ยวกับ <?= e(SITE_NAME) ?></h2>
                <p><?= e(SITE_NAME) ?> คือโรงแรมสไตล์ Modern Minimal Luxury ที่ออกแบบให้ทุกรายละเอียดเรียบง่ายแต่ใส่ใจ
                    ห้องพักทุกห้องตกแต่งด้วยโทนสีน้ำตาลอบอุ่น ครีม และทองอ่อน เพื่อให้คุณพักผ่อนได้อย่างเต็มที่</p>
                <p>จองห้องพักออนไลน์ได้ตลอด 24 ชั่วโมง ตรวจสอบห้องว่างและราคารวมได้ทันที พร้อมติดตามสถานะการจองผ่านบัญชีสมาชิก</p>
                <div class="d-flex gap-4 mt-3">
                    <div><div class="room-price">14:00 น.</div><small class="text-muted">เวลาเช็กอิน</small></div>
                    <div><div class="room-price">12:00 น.</div><small class="text-muted">เวลาเช็กเอาต์</small></div>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="row g-3 text-center">
                    <div class="col-6"><div class="box-soft h-100"><i class="bi bi-wifi fs-2" style="color:var(--gold-dark)"></i><div class="mt-2">Wi-Fi ความเร็วสูง</div></div></div>
                    <div class="col-6"><div class="box-soft h-100"><i class="bi bi-p-circle fs-2" style="color:var(--gold-dark)"></i><div class="mt-2">ที่จอดรถ</div></div></div>
                    <div class="col-6"><div class="box-soft h-100"><i class="bi bi-cup-hot fs-2" style="color:var(--gold-dark)"></i><div class="mt-2">อาหารเช้า</div></div></div>
                    <div class="col-6"><div class="box-soft h-100"><i class="bi bi-headset fs-2" style="color:var(--gold-dark)"></i><div class="mt-2">บริการ 24 ชั่วโมง</div></div></div>
                </div>
            </div>
        </div>
    </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
