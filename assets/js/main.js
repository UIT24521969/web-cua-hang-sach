/**
 * Smart Bookstore — Enhanced Global JS (XSS-safe with textContent)
 */

function toggleAIChat() {
    var box = document.getElementById('aiChatBox');
    if (!box) return;
    box.classList.toggle('open');
    if (box.classList.contains('open')) {
        var inp = document.getElementById('aiUserInput');
        if (inp) inp.focus();
    }
}

function quickAskAI(text) {
    var box = document.getElementById('aiChatBox');
    if (box && !box.classList.contains('open')) box.classList.add('open');
    var input = document.getElementById('aiUserInput');
    if (input) {
        input.value = text;
        sendAIChat();
    }
}

function appendAIMessage(roleClass, text) {
    var logs = document.getElementById('aiChatLogs');
    if (!logs) return null;
    var div = document.createElement('div');
    div.className = 'ai-msg ' + roleClass;
    div.textContent = text;
    logs.appendChild(div);
    logs.scrollTop = logs.scrollHeight;
    return div;
}

function sendAIChat() {
    var input = document.getElementById('aiUserInput');
    if (!input) return;
    var message = input.value.trim();
    if (!message) return;

    appendAIMessage('ai-msg-user', message);
    input.value = '';
    var loadingEl = appendAIMessage('ai-msg-bot', 'Đang tìm sách phù hợp...');

    fetch('index.php?action=ai-chat', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ message: message })
    })
    .then(function (res) { return res.json(); })
    .then(function (data) {
        if (loadingEl && loadingEl.parentNode) loadingEl.parentNode.removeChild(loadingEl);
        var reply = (data && data.reply) ? String(data.reply) : 'Không nhận được phản hồi từ Trợ lý AI.';
        var cls = (data && data.status === 'success') ? 'ai-msg-bot' : 'ai-msg-err';
        appendAIMessage(cls, reply);
    })
    .catch(function () {
        if (loadingEl && loadingEl.parentNode) loadingEl.parentNode.removeChild(loadingEl);
        appendAIMessage('ai-msg-err', 'Không thể kết nối tới Trợ lý AI. Vui lòng thử lại.');
    });
}

function changeQty(id, delta, max) {
    var input = document.getElementById('qty_' + id);
    if (!input) return;
    var val = parseInt(input.value, 10) || 1;
    val += delta;
    if (val < 1) val = 1;
    if (max && val > max) val = max;
    input.value = val;
}

function toggleBankInfo(show) {
    var box = document.getElementById('bankInfoBox');
    if (box) box.style.display = show ? 'block' : 'none';
}

function fillDemoLogin(email, pass) {
    var eInput = document.getElementById('email');
    var pInput = document.getElementById('password');
    if (eInput) eInput.value = email;
    if (pInput) pInput.value = pass;
}

/* ---------- HERO SLIDER ---------- */
var heroIdx = 0;
var heroTimer = null;

function showHeroSlide(index) {
    var slides = document.querySelectorAll('.hero-slide');
    var dots = document.querySelectorAll('.slider-dot');
    if (!slides.length) return;
    heroIdx = (index + slides.length) % slides.length;
    slides.forEach(function (s, i) { s.classList.toggle('active', i === heroIdx); });
    dots.forEach(function (d, i) { d.classList.toggle('active', i === heroIdx); });
}

function moveHeroSlide(delta) {
    showHeroSlide(heroIdx + delta);
    restartHeroTimer();
}

function goHeroSlide(index) {
    showHeroSlide(index);
    restartHeroTimer();
}

function restartHeroTimer() {
    if (heroTimer) clearInterval(heroTimer);
    if (document.querySelectorAll('.hero-slide').length > 1) {
        heroTimer = setInterval(function () { showHeroSlide(heroIdx + 1); }, 6000);
    }
}

/* ---------- INTERACTIVE STAR PICKER (DETAIL PAGE) ---------- */
function setStarRating(val) {
    var hidden = document.getElementById('ratingInput');
    if (hidden) hidden.value = val;
    var stars = document.querySelectorAll('#starPicker span');
    stars.forEach(function (st) {
        var sVal = parseInt(st.getAttribute('data-val'), 10);
        st.classList.toggle('active', sVal <= val);
    });
    var label = document.getElementById('ratingLabel');
    var texts = { 1: '1 sao — Kém', 2: '2 sao — Chưa hài lòng', 3: '3 sao — Tạm ổn', 4: '4 sao — Rất hay', 5: '5 sao — Tuyệt vời!' };
    if (label && texts[val]) label.textContent = texts[val];
}

/* ---------- IMPORT RECEIPT DYNAMIC ROWS ---------- */
function recalcImportTotal() {
    var rows = document.querySelectorAll('#importRowsBody tr');
    var total = 0;
    rows.forEach(function (row) {
        var q = parseFloat((row.querySelector('.imp-qty') || {}).value) || 0;
        var p = parseFloat((row.querySelector('.imp-price') || {}).value) || 0;
        var sub = q * p;
        var subEl = row.querySelector('.imp-sub');
        if (subEl) subEl.textContent = sub.toLocaleString('vi-VN') + ' đ';
        total += sub;
    });
    var totalEl = document.getElementById('importTotalDisplay');
    if (totalEl) totalEl.textContent = total.toLocaleString('vi-VN') + ' đ';
}

function addImportRow() {
    var tbody = document.getElementById('importRowsBody');
    var tmpl = document.getElementById('importBookOptions');
    if (!tbody || !tmpl) return;

    var tr = document.createElement('tr');
    var tdBook = document.createElement('td');
    var sel = document.createElement('select');
    sel.name = 'book_id[]';
    sel.className = 'form-control';
    sel.required = true;
    sel.innerHTML = tmpl.innerHTML;
    tdBook.appendChild(sel);

    var tdQty = document.createElement('td');
    var inpQty = document.createElement('input');
    inpQty.type = 'number'; inpQty.name = 'quantity[]'; inpQty.min = '1'; inpQty.value = '10';
    inpQty.className = 'form-control imp-qty'; inpQty.required = true; inpQty.oninput = recalcImportTotal;
    tdQty.appendChild(inpQty);

    var tdPrice = document.createElement('td');
    var inpPrice = document.createElement('input');
    inpPrice.type = 'number'; inpPrice.name = 'import_price[]'; inpPrice.min = '0'; inpPrice.step = '1000'; inpPrice.value = '50000';
    inpPrice.className = 'form-control imp-price'; inpPrice.required = true; inpPrice.oninput = recalcImportTotal;
    tdPrice.appendChild(inpPrice);

    var tdSub = document.createElement('td');
    tdSub.className = 'text-right imp-sub'; tdSub.style.fontWeight = '700'; tdSub.textContent = '500.000 đ';

    var tdDel = document.createElement('td');
    tdDel.className = 'text-center';
    var btnDel = document.createElement('button');
    btnDel.type = 'button'; btnDel.className = 'btn btn-danger btn-sm'; btnDel.textContent = '✕';
    btnDel.onclick = function () { removeImportRow(btnDel); };
    tdDel.appendChild(btnDel);

    tr.appendChild(tdBook); tr.appendChild(tdQty); tr.appendChild(tdPrice); tr.appendChild(tdSub); tr.appendChild(tdDel);
    tbody.appendChild(tr);
    recalcImportTotal();
}

function removeImportRow(btn) {
    var tbody = document.getElementById('importRowsBody');
    if (!tbody || tbody.rows.length <= 1) return;
    var tr = btn.closest('tr');
    if (tr) tr.parentNode.removeChild(tr);
    recalcImportTotal();
}

/* ---------- INIT ---------- */
document.addEventListener('DOMContentLoaded', function () {
    // Hero slider
    if (document.querySelectorAll('.hero-slide').length) {
        showHeroSlide(0);
        restartHeroTimer();
    }

    // Banking radio state restore
    var bankingRadio = document.querySelector('input[name="payment_method"][value="BANKING"]');
    if (bankingRadio && bankingRadio.checked) toggleBankInfo(true);

    // Back to top button
    var topBtn = document.getElementById('backToTop');
    if (topBtn) {
        window.addEventListener('scroll', function () {
            topBtn.classList.toggle('show', window.scrollY > 360);
        });
    }

    // Scroll reveal animation
    var reveals = document.querySelectorAll('.reveal');
    if (reveals.length && 'IntersectionObserver' in window) {
        var obs = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                if (entry.isIntersecting) {
                    entry.target.classList.add('visible');
                    obs.unobserve(entry.target);
                }
            });
        }, { threshold: 0.08 });
        reveals.forEach(function (el) { obs.observe(el); });
    } else {
        reveals.forEach(function (el) { el.classList.add('visible'); });
    }

    // Draggable AI Chat Box
    var chatBox = document.getElementById('aiChatBox');
    var chatHeader = document.getElementById('aiChatHeader');
    if (chatBox && chatHeader) {
        var pos1 = 0, pos2 = 0, pos3 = 0, pos4 = 0;
        chatHeader.onmousedown = function (e) {
            if (e.target.closest('button')) return;
            e.preventDefault();
            pos3 = e.clientX; pos4 = e.clientY;
            document.onmouseup = function () { document.onmouseup = null; document.onmousemove = null; };
            document.onmousemove = function (ev) {
                ev.preventDefault();
                pos1 = pos3 - ev.clientX; pos2 = pos4 - ev.clientY;
                pos3 = ev.clientX; pos4 = ev.clientY;
                chatBox.style.top = (chatBox.offsetTop - pos2) + 'px';
                chatBox.style.left = (chatBox.offsetLeft - pos1) + 'px';
                chatBox.style.bottom = 'auto'; chatBox.style.right = 'auto';
            };
        };
    }

    if (document.getElementById('importRowsBody')) recalcImportTotal();
});

/* ============================================================================
   PHASE 3 JS: TOAST, AJAX CART, WISHLIST, QUICK-VIEW MODAL, LIVE SEARCH, COUPON
   ============================================================================ */

function getCsrfToken() {
    var meta = document.querySelector('meta[name="csrf-token"]');
    return meta ? meta.getAttribute('content') : '';
}

function showToast(message, type) {
    var container = document.getElementById('toastContainer');
    if (!container) return;
    var el = document.createElement('div');
    el.className = 'toast toast-' + (type || 'success');
    el.textContent = message;
    container.appendChild(el);
    setTimeout(function () {
        el.style.opacity = '0';
        el.style.transform = 'translateX(20px)';
        el.style.transition = 'all 0.25s';
        setTimeout(function () { if (el.parentNode) el.parentNode.removeChild(el); }, 260);
    }, 3200);
}

function updateNavBadge(id, count) {
    var b = document.getElementById(id);
    if (!b) return;
    b.textContent = count;
    b.style.display = count > 0 ? 'inline-flex' : 'none';
    b.classList.remove('badge-pop');
    void b.offsetWidth;
    b.classList.add('badge-pop');
}

function ajaxAddToCart(bookId, qty) {
    var fd = new FormData();
    fd.append('id', bookId);
    fd.append('quantity', qty || 1);
    fetch('index.php?action=add-to-cart', {
        method: 'POST',
        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
        body: fd
    })
    .then(function (r) { return r.json(); })
    .then(function (data) {
        if (data && data.ok) {
            updateNavBadge('navCartBadge', data.cart_count);
            showToast('🛒 ' + data.message, 'success');
        } else {
            showToast('⚠️ ' + ((data && data.message) || 'Không thể thêm vào giỏ.'), 'error');
        }
    })
    .catch(function () {
        showToast('Lỗi kết nối khi thêm vào giỏ hàng.', 'error');
    });
}

function toggleWishlist(bookId, btnEl) {
    var fd = new FormData();
    fd.append('book_id', bookId);
    fd.append('csrf_token', getCsrfToken());
    fetch('index.php?action=toggle-wishlist', {
        method: 'POST',
        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
        body: fd
    })
    .then(function (r) { return r.json(); })
    .then(function (data) {
        if (data && data.require_login) {
            showToast('🔒 ' + data.message, 'warning');
            setTimeout(function () { window.location.href = 'index.php?action=login'; }, 900);
            return;
        }
        if (data && data.ok) {
            if (btnEl) {
                btnEl.classList.toggle('liked', data.liked);
                btnEl.innerHTML = data.liked ? '<i class="fa-solid fa-heart"></i>' : '<i class="fa-regular fa-heart"></i>';
            }
            updateNavBadge('navWishBadge', data.count);
            showToast(data.message, data.liked ? 'success' : 'warning');
        } else {
            showToast('⚠️ ' + ((data && data.message) || 'Thao tác thất bại.'), 'error');
        }
    })
    .catch(function () { showToast('Lỗi kết nối server.', 'error'); });
}

function openQuickView(bookId) {
    fetch('index.php?action=quick-view&id=' + encodeURIComponent(bookId))
    .then(function (r) { return r.json(); })
    .then(function (b) {
        if (!b || !b.ok) { showToast('Không tải được thông tin sách.', 'error'); return; }
        document.getElementById('qvImg').src = b.cover_url;
        document.getElementById('qvImg').alt = b.title;
        document.getElementById('qvCat').textContent = b.category;
        document.getElementById('qvTitle').textContent = b.title;
        document.getElementById('qvMeta').textContent = 'Tác giả: ' + b.author + ' • NXB: ' + b.publisher + (b.isbn ? ' • ISBN: ' + b.isbn : '');
        document.getElementById('qvRating').textContent = b.review_count > 0 ? ('★ ' + b.avg_rating + '/5 (' + b.review_count + ' đánh giá)') : 'Chưa có đánh giá';
        document.getElementById('qvPrice').textContent = b.price_fmt;
        var stEl = document.getElementById('qvStock');
        stEl.textContent = '';
        var stBadge = document.createElement('span');
        if (b.stock_qty <= 0) { stBadge.className = 'badge badge-out'; stBadge.textContent = 'Tạm hết hàng'; }
        else if (b.stock_qty <= 5) { stBadge.className = 'badge badge-low'; stBadge.textContent = 'Sắp hết — Còn ' + b.stock_qty + ' cuốn'; }
        else { stBadge.className = 'badge badge-ok'; stBadge.textContent = 'Còn ' + b.stock_qty + ' cuốn trong kho'; }
        stEl.appendChild(stBadge);
        document.getElementById('qvDesc').textContent = b.description;
        document.getElementById('qvDetailLink').href = 'index.php?action=detail&id=' + b.book_id;
        var addBtn = document.getElementById('qvAddBtn');
        addBtn.disabled = b.stock_qty <= 0;
        addBtn.onclick = function () { ajaxAddToCart(b.book_id, 1); closeQuickView(); };
        document.getElementById('quickViewModal').classList.add('open');
    })
    .catch(function () { showToast('Lỗi tải xem nhanh.', 'error'); });
}

function closeQuickView() {
    var m = document.getElementById('quickViewModal');
    if (m) m.classList.remove('open');
}

function applyCouponChip(code) {
    var inp = document.getElementById('coupon_code');
    if (inp) {
        inp.value = code;
        updateCheckoutCouponPreview();
    }
}

function updateCheckoutCouponPreview() {
    var inp = document.getElementById('coupon_code');
    var subEl = document.getElementById('checkoutSubtotal');
    var discRow = document.getElementById('discountRow');
    var discVal = document.getElementById('checkoutDiscount');
    var totalEl = document.getElementById('checkoutTotal');
    var hintEl = document.getElementById('couponHint');
    if (!inp || !subEl || !totalEl) return;

    var subtotal = parseFloat(subEl.getAttribute('data-val')) || 0;
    var code = inp.value.trim().toUpperCase();
    var discount = 0;
    var hint = '';

    if (code === 'UIT10') {
        discount = Math.min(50000, Math.round(subtotal * 0.10));
        hint = '✓ Áp dụng UIT10: giảm 10% (tối đa 50.000 đ)';
    } else if (code === 'FREESHIP') {
        if (subtotal >= 150000) { discount = 25000; hint = '✓ Áp dụng FREESHIP: giảm 25.000 đ'; }
        else hint = 'Mã FREESHIP yêu cầu đơn tối thiểu 150.000 đ';
    } else if (code === 'BOOK50K') {
        if (subtotal >= 300000) { discount = 50000; hint = '✓ Áp dụng BOOK50K: giảm 50.000 đ'; }
        else hint = 'Mã BOOK50K yêu cầu đơn tối thiểu 300.000 đ';
    } else if (code !== '') {
        hint = 'Mã chưa hợp lệ (thử: UIT10, FREESHIP, BOOK50K)';
    }

    if (discRow && discVal) {
        discRow.style.display = discount > 0 ? 'flex' : 'none';
        discVal.textContent = '-' + discount.toLocaleString('vi-VN') + ' đ';
    }
    totalEl.textContent = Math.max(0, subtotal - discount).toLocaleString('vi-VN') + ' đ';
    if (hintEl) {
        hintEl.textContent = hint;
        hintEl.style.color = discount > 0 ? '#16a34a' : '#d97706';
    }
}

/* Live Search Autocomplete (XSS-safe DOM creation) */
document.addEventListener('DOMContentLoaded', function () {
    var inp = document.getElementById('liveSearchInput');
    var dd = document.getElementById('liveSearchDropdown');
    var timer = null;

    if (inp && dd) {
        inp.addEventListener('input', function () {
            clearTimeout(timer);
            var q = inp.value.trim();
            if (q.length < 1) { dd.classList.remove('open'); dd.textContent = ''; return; }
            timer = setTimeout(function () {
                fetch('index.php?action=search-suggest&q=' + encodeURIComponent(q))
                .then(function (r) { return r.json(); })
                .then(function (data) {
                    dd.textContent = '';
                    var items = (data && data.items) || [];
                    if (!items.length) {
                        var em = document.createElement('div');
                        em.className = 'ls-empty';
                        em.textContent = 'Không tìm thấy sách khớp "' + q + '"';
                        dd.appendChild(em);
                    } else {
                        items.forEach(function (it) {
                            var a = document.createElement('a');
                            a.className = 'ls-item';
                            a.href = 'index.php?action=detail&id=' + it.book_id;
                            var img = document.createElement('img');
                            img.src = it.cover_url;
                            img.alt = it.title;
                            var info = document.createElement('div');
                            info.className = 'ls-info';
                            var t = document.createElement('div');
                            t.className = 'ls-title';
                            t.textContent = it.title;
                            var s = document.createElement('div');
                            s.className = 'ls-sub';
                            s.textContent = it.author + (it.stock_qty > 0 ? (' • Còn ' + it.stock_qty) : ' • Hết hàng');
                            info.appendChild(t); info.appendChild(s);
                            var p = document.createElement('div');
                            p.className = 'ls-price';
                            p.textContent = it.price_fmt;
                            a.appendChild(img); a.appendChild(info); a.appendChild(p);
                            dd.appendChild(a);
                        });
                    }
                    dd.classList.add('open');
                }).catch(function () {});
            }, 220);
        });

        document.addEventListener('click', function (ev) {
            if (!ev.target.closest('.nav-search-wrap')) dd.classList.remove('open');
        });
    }

    document.addEventListener('keydown', function (ev) {
        if (ev.key === 'Escape') closeQuickView();
    });

    var couponInp = document.getElementById('coupon_code');
    if (couponInp) {
        couponInp.addEventListener('input', updateCheckoutCouponPreview);
        updateCheckoutCouponPreview();
    }
});
