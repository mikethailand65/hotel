<?php
/**
 * ไฟล์: includes/footer.php
 * หน้าที่: ส่วนท้ายของหน้าเว็บฝั่งผู้ใช้ และโหลด JavaScript
 * หมายเหตุ: ถ้าหน้าไหนต้องการ script เพิ่ม ให้กำหนด $extra_js (HTML ของ <script>) ก่อน include ไฟล์นี้
 */
?>
<footer class="site-footer mt-5">
    <div class="container py-5">
        <div class="row g-4">
            <div class="col-md-5">
                <h5 class="footer-brand"><?= e(SITE_NAME) ?></h5>
                <p class="mb-0">โรงแรมสไตล์มินิมอลลักชัวรี่ ให้คุณพักผ่อนอย่างสงบ ท่ามกลางบรรยากาศอบอุ่นและการบริการระดับพรีเมียม</p>
            </div>
            <div class="col-md-3">
                <h6 class="footer-title">เมนู</h6>
                <ul class="list-unstyled mb-0">
                    <li><a href="<?= url('index.php') ?>">หน้าแรก</a></li>
                    <li><a href="<?= url('rooms.php') ?>">ห้องพัก</a></li>
                    <li><a href="<?= url('my_bookings.php') ?>">การจองของฉัน</a></li>
                </ul>
            </div>
            <div class="col-md-4">
                <h6 class="footer-title">ติดต่อเรา</h6>
                <ul class="list-unstyled mb-0">
                    <li><i class="bi bi-geo-alt me-2"></i>123 ถ.มิตรภาพ จ.มุกดาหาร</li>
                    <li><i class="bi bi-telephone me-2"></i>042-000-000</li>
                    <li><i class="bi bi-envelope me-2"></i>info@aurumhotel.example</li>
                </ul>
            </div>
        </div>
    </div>
    <div class="footer-bottom text-center py-3">
        &copy; <?= date('Y') ?> <?= e(SITE_NAME) ?>. สงวนลิขสิทธิ์
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= url('assets/js/main.js') ?>"></script>
<?= $extra_js ?? '' ?>
</body>
</html>
