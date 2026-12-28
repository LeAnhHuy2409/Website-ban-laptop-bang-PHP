        </div><!-- /.layout-grid -->
    </div><!-- /.container -->
</main>

<?php $storeContact = get_store_contact_info($conn); ?>
<footer class="site-footer">
    <div class="container">
        <div class="footer-grid">
            <div>
                <div class="footer-brand">
                    <span class="footer-brand-icon">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M18 5a2 2 0 0 1 2 2v8.526a2 2 0 0 0 .212.897l1.068 2.127a1 1 0 0 1-.9 1.45H3.62a1 1 0 0 1-.9-1.45l1.068-2.127A2 2 0 0 0 4 15.526V7a2 2 0 0 1 2-2z"/><path d="M20.054 15.987H3.946"/></svg>
                    </span>
                    <span class="footer-brand-name">laptop<em>store</em></span>
                </div>
                <p class="footer-desc">Laptop chính hãng, giá minh bạch, tư vấn đúng nhu cầu. Hơn 10 năm đồng hành cùng người dùng Việt.</p>
                <ul class="footer-contact-list">
                    <li>
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 10c0 4.993-5.539 10.193-7.399 11.799a1 1 0 0 1-1.202 0C9.539 20.193 4 14.993 4 10a8 8 0 0 1 16 0"/><circle cx="12" cy="10" r="3"/></svg>
                        <span><?php echo e($storeContact['address']); ?></span>
                    </li>
                    <li>
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M13.832 16.568a1 1 0 0 0 1.213-.303l.355-.465A2 2 0 0 1 17 15h3a2 2 0 0 1 2 2v3a2 2 0 0 1-2 2A18 18 0 0 1 2 4a2 2 0 0 1 2-2h3a2 2 0 0 1 2 2v3a2 2 0 0 1-.8 1.6l-.468.351a1 1 0 0 0-.292 1.233 14 14 0 0 0 6.392 6.384"/></svg>
                        <span><?php echo e($storeContact['sales_hotline']); ?><?php echo $storeContact['working_hours'] !== '' ? ' &middot; ' . e($storeContact['working_hours']) : ''; ?></span>
                    </li>
                    <li>
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m22 7-8.991 5.727a2 2 0 0 1-2.009 0L2 7"/><rect x="2" y="4" width="20" height="16" rx="2"/></svg>
                        <span><?php echo e($storeContact['email']); ?></span>
                    </li>
                </ul>
            </div>
            <div>
                <h4>Sản phẩm</h4>
                <ul class="footer-links">
                    <li><a href="index.php?mod=product&group=10">Laptop Gaming</a></li>
                    <li><a href="index.php?mod=product&group=11">Văn phòng – Học tập</a></li>
                    <li><a href="index.php?mod=product&group=12">Đồ hoạ – Kỹ thuật</a></li>
                    <li><a href="index.php?mod=product&group=13">Mỏng nhẹ – Cao cấp</a></li>
                </ul>
            </div>
            <div>
                <h4>Hỗ trợ</h4>
                <ul class="footer-links">
                    <li><a href="index.php?mod=about">Giới thiệu cửa hàng</a></li>
                    <li><a href="index.php?mod=news">Tin tức &amp; Tư vấn</a></li>
                    <li><a href="index.php?mod=contact">Liên hệ &amp; Góp ý</a></li>
                    <li><a href="index.php?mod=customer&act=profile">Tra cứu đơn hàng</a></li>
                </ul>
            </div>
            <div>
                <h4>Nhận tin khuyến mãi</h4>
                <p class="footer-newsletter-sub">Ưu đãi mới mỗi tuần, không spam.</p>
                <form class="footer-newsletter-form" onsubmit="event.preventDefault(); this.reset(); alert('Cảm ơn bạn đã đăng ký nhận tin khuyến mãi!');">
                    <input type="email" placeholder="Email của bạn" required />
                    <button type="submit">Đăng ký</button>
                </form>
            </div>
        </div>
        <div class="footer-bottom">
            <p>&copy; <?php echo date('Y'); ?> LaptopStore. Bảo lưu mọi quyền.</p>
            <p>Thanh toán: Visa &middot; Mastercard &middot; MoMo &middot; VNPay &middot; Trả góp 0%</p>
        </div>
    </div>
</footer>

<script>
(function() {
    var slides = document.querySelectorAll('.slide-item');
    var dots = document.querySelectorAll('.slide-dot');
    var prevBtn = document.querySelector('.slide-prev');
    var nextBtn = document.querySelector('.slide-next');
    if (slides.length) {
        var current = 0;
        function showSlide(idx) {
            var nextIdx = (idx + slides.length) % slides.length;
            slides.forEach(function(s, i) { s.classList.toggle('active', i === nextIdx); });
            dots.forEach(function(d, i) { d.classList.toggle('active', i === nextIdx); });
            current = nextIdx;
        }
        dots.forEach(function(dot, idx) {
            dot.addEventListener('click', function() { showSlide(idx); });
        });
        if (prevBtn) prevBtn.addEventListener('click', function() { showSlide(current - 1); });
        if (nextBtn) nextBtn.addEventListener('click', function() { showSlide(current + 1); });
        if (slides.length > 1) {
            setInterval(function() { showSlide(current + 1); }, 5000);
        }
    }
    var filterBtn = document.getElementById('mobileFilterBtn');
    var sidebar = document.getElementById('catalogSidebar');
    if (filterBtn && sidebar) {
        filterBtn.addEventListener('click', function() {
            sidebar.classList.toggle('mobile-open');
        });
    }
})();
</script>
<?php include __DIR__ . '/chat_widget.php'; ?>
<?php echo render_password_toggle_script(); ?>
</body>
</html>