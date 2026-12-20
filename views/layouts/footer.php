    </div><!-- /.container -->
</main>

<footer id="contact" class="site-footer">
    <div class="footer-accent-bar"></div>
    <div class="container">
        <div class="footer-grid">
            <div>
                <a href="index.php" class="brand footer-brand">
                    <img src="assets/images/logo.svg" alt="Smart Bookstore" class="brand-logo-img">
                    <span class="brand-text">
                        <strong class="brand-wordmark" style="color: #FFFFFF;">Smart <span style="color: #60A5FA;">Bookstore</span></strong>
                        <span style="color: #94A3B8;">TRI THỨC &amp; HỌC TẬP THÔNG MINH</span>
                    </span>
                </a>
                <p style="margin-top: 12px;">Hệ thống quản lý &amp; bán sách trực tuyến tích hợp Trợ lý AI, báo cáo biểu đồ Chart.js, kiểm kê kho và phân quyền RBAC 3 vai trò.</p>
                <div class="footer-badges">
                    <span><i class="fa-solid fa-shield-halved"></i> CSRF &amp; XSS Safe</span>
                    <span><i class="fa-solid fa-wand-magic-sparkles"></i> AI 24/7</span>
                    <span><i class="fa-solid fa-truck-fast"></i> COD / VietQR</span>
                </div>
            </div>
            <div>
                <h4><i class="fa-solid fa-compass"></i> Liên kết nhanh</h4>
                <ul class="footer-links">
                    <li><a href="index.php"><i class="fa-solid fa-angle-right"></i> Trang chủ &amp; Khám phá sách</a></li>
                    <li><a href="index.php?action=home&sort=bestseller#catalog"><i class="fa-solid fa-angle-right"></i> Sách bán chạy nhất</a></li>
                    <li><a href="index.php?action=cart"><i class="fa-solid fa-angle-right"></i> Giỏ hàng của bạn</a></li>
                    <li><a href="index.php?action=track-order"><i class="fa-solid fa-angle-right"></i> Tra cứu hành trình đơn hàng</a></li>
                </ul>
            </div>
            <div>
                <h4><i class="fa-solid fa-location-dot"></i> Thông tin liên hệ</h4>
                <p><i class="fa-solid fa-map-pin"></i> 123 Đường Sách, Quận 1, TP.HCM</p>
                <p><i class="fa-solid fa-phone"></i> Hotline: 0988 123 456</p>
                <p><i class="fa-solid fa-envelope"></i> contact@smartbookstore.vn</p>
            </div>
            <div>
                <h4><i class="fa-solid fa-clock"></i> Giờ phục vụ</h4>
                <p><i class="fa-solid fa-store"></i> 08:00 - 21:00 (Thứ 2 - CN)</p>
                <p><i class="fa-solid fa-bolt"></i> Giao nhanh nội thành TP.HCM 2 giờ</p>
                <div class="footer-socials">
                    <a href="javascript:void(0)" aria-label="Facebook"><i class="fa-brands fa-facebook-f"></i></a>
                    <a href="javascript:void(0)" aria-label="Instagram"><i class="fa-brands fa-instagram"></i></a>
                    <a href="javascript:void(0)" aria-label="YouTube"><i class="fa-brands fa-youtube"></i></a>
                    <a href="javascript:void(0)" aria-label="GitHub"><i class="fa-brands fa-github"></i></a>
                </div>
            </div>
        </div>
        <div class="footer-bottom">
            &copy; <?= date('Y') ?> Smart Bookstore — Đồ án môn Phát triển Ứng dụng Web (IS207), Trường Đại học Công nghệ Thông tin (ĐHQG-HCM).
        </div>
    </div>
</footer>

<!-- TOAST NOTIFICATION CONTAINER -->
<div id="toastContainer" class="toast-container no-print" aria-live="polite"></div>

<!-- QUICK VIEW BOOK MODAL -->
<div id="quickViewModal" class="qv-backdrop no-print" onclick="if(event.target===this) closeQuickView();">
    <div class="qv-modal" role="dialog" aria-label="Xem nhanh sách">
        <button type="button" class="qv-close" onclick="closeQuickView()" aria-label="Đóng"><i class="fa-solid fa-xmark"></i></button>
        <div class="qv-grid">
            <div class="qv-cover-wrap"><img id="qvImg" src="data:image/gif;base64,R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7" alt="Bìa sách"></div>
            <div class="qv-info">
                <span id="qvCat" class="badge badge-processing"></span>
                <h2 id="qvTitle" style="margin: 8px 0 6px; font-size: 22px; color: #0f172a;"></h2>
                <div id="qvMeta" class="text-muted" style="font-size: 13px; margin-bottom: 8px;"></div>
                <div id="qvRating" class="stars" style="font-size: 13.5px; margin-bottom: 8px;"></div>
                <div id="qvPrice" style="font-size: 26px; font-weight: 800; color: #EA580C; margin-bottom: 8px;"></div>
                <div id="qvStock" style="margin-bottom: 12px;"></div>
                <p id="qvDesc" style="font-size: 13.5px; color: #334155; line-height: 1.6; margin: 0 0 18px;"></p>
                <div style="display: flex; gap: 10px; flex-wrap: wrap;">
                    <button type="button" id="qvAddBtn" class="btn btn-success"><i class="fa-solid fa-cart-plus"></i> Thêm vào giỏ</button>
                    <a id="qvDetailLink" href="#" class="btn btn-outline">Xem chi tiết <i class="fa-solid fa-arrow-right"></i></a>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- BACK TO TOP BUTTON -->
<button type="button" id="backToTop" class="back-to-top no-print" onclick="window.scrollTo({top:0,behavior:'smooth'})" title="Lên đầu trang" aria-label="Lên đầu trang">
    <i class="fa-solid fa-arrow-up"></i>
</button>

<!-- GLOBAL FLOATING AI ASSISTANT WIDGET -->
<div class="ai-widget no-print">
    <div class="ai-chat-box" id="aiChatBox" role="dialog" aria-label="Trợ lý AI tư vấn sách">
        <div class="ai-chat-header" id="aiChatHeader">
            <span><i class="fa-solid fa-wand-magic-sparkles"></i> Trợ lý Tư vấn Sách AI</span>
            <button type="button" class="ai-chat-close" onclick="toggleAIChat()" aria-label="Đóng"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <div class="ai-chat-logs" id="aiChatLogs">
            <div class="ai-msg ai-msg-bot">Chào bạn! Mình là Trợ lý AI của Smart Bookstore. Bạn muốn tìm sách theo chủ đề, tầm giá hay kiểm tra kho? Chọn nhanh gợi ý bên dưới nhé!</div>
        </div>
        <div class="ai-quick-chips">
            <button type="button" class="ai-chip" onclick="quickAskAI('Gợi ý sách lập trình dưới 200k')"><i class="fa-solid fa-code"></i> Lập trình</button>
            <button type="button" class="ai-chip" onclick="quickAskAI('Gợi ý sách dưới 100k')"><i class="fa-solid fa-tag"></i> Dưới 100k</button>
            <button type="button" class="ai-chip" onclick="quickAskAI('Gợi ý sách kinh tế hay')"><i class="fa-solid fa-chart-line"></i> Kinh tế</button>
            <button type="button" class="ai-chip" onclick="quickAskAI('Sách nào đang sắp hết hàng?')"><i class="fa-solid fa-triangle-exclamation"></i> Sắp hết</button>
        </div>
        <div class="ai-chat-input">
            <input type="text" id="aiUserInput" placeholder="Nhập câu hỏi cho AI..." onkeydown="if(event.key==='Enter') sendAIChat();">
            <button type="button" class="btn btn-primary btn-sm" onclick="sendAIChat()"><i class="fa-solid fa-paper-plane"></i></button>
        </div>
    </div>
    <button type="button" class="ai-fab" onclick="toggleAIChat()" title="Mở Trợ lý AI">
        <span class="ai-fab-pulse"></span>
        <i class="fa-solid fa-wand-magic-sparkles"></i>
    </button>
</div>

<?php if (!empty($includeChartJs)): ?>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
<?php endif; ?>
<script src="assets/js/main.js"></script>
</body>
</html>
