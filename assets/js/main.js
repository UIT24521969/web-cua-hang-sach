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
    if (document.querySelector('.cart-item-check')) {
        updateCartSelectionSummary();
    }
}

function toggleAllCartItems(master) {
    var checks = document.querySelectorAll('.cart-item-check');
    checks.forEach(function (cb) { cb.checked = master.checked; });
    updateCartSelectionSummary();
}

function updateCartSelectionSummary() {
    var checks = document.querySelectorAll('.cart-item-check');
    if (!checks.length) return;

    var selectedCount = 0;
    var selectedTotal = 0;
    checks.forEach(function (cb) {
        var id = cb.getAttribute('data-id');
        var price = parseFloat(cb.getAttribute('data-price')) || 0;
        var max = parseInt(cb.getAttribute('data-max'), 10) || 0;
        var qtyInput = document.getElementById('qty_' + id);
        var qty = qtyInput ? (parseInt(qtyInput.value, 10) || 1) : 1;
        if (qty < 1) qty = 1;
        if (max > 0 && qty > max) qty = max;
        var sub = price * qty;

        var subEl = document.getElementById('cartSub_' + id);
        if (subEl) subEl.textContent = sub.toLocaleString('vi-VN') + ' đ';

        var row = document.querySelector('[data-cart-row="' + id + '"]');
        if (row) row.classList.toggle('is-unselected', !cb.checked);

        if (cb.checked) {
            selectedCount++;
            selectedTotal += sub;
        }
    });

    var totalItems = checks.length;
    var master = document.getElementById('cartSelectAll');
    if (master) {
        master.checked = selectedCount === totalItems;
        master.indeterminate = selectedCount > 0 && selectedCount < totalItems;
    }

    var countEl = document.getElementById('cartSelectedCount');
    if (countEl) countEl.textContent = selectedCount;

    var totalEl = document.getElementById('cartSelectedTotal');
    if (totalEl) totalEl.textContent = selectedTotal.toLocaleString('vi-VN') + ' đ';

    var noteEl = document.getElementById('cartUnselectedNote');
    if (noteEl) {
        var remain = totalItems - selectedCount;
        if (selectedCount > 0 && remain > 0) {
            noteEl.style.display = 'block';
            noteEl.textContent = remain + ' sách không chọn sẽ giữ lại trong giỏ.';
        } else {
            noteEl.style.display = 'none';
        }
    }

    var btn = document.getElementById('cartCheckoutBtn');
    if (btn) btn.disabled = selectedCount === 0;
}

function toggleAllCheckoutItems(master) {
    var checks = document.querySelectorAll('.checkout-item-check');
    checks.forEach(function (cb) { cb.checked = master.checked; });
    updateCheckoutSelection();
}

function updateCheckoutSelection() {
    var checks = document.querySelectorAll('.checkout-item-check');
    if (!checks.length) return;

    var selectedCount = 0;
    var selectedQty = 0;
    var subtotal = 0;
    checks.forEach(function (cb) {
        var row = cb.closest('.checkout-item');
        if (row) row.classList.toggle('is-unselected', !cb.checked);
        if (cb.checked) {
            selectedCount++;
            selectedQty += parseInt(cb.getAttribute('data-qty'), 10) || 0;
            subtotal += parseFloat(cb.getAttribute('data-sub')) || 0;
        }
    });

    var totalItems = checks.length;
    var master = document.getElementById('checkoutSelectAll');
    if (master) {
        master.checked = selectedCount === totalItems;
        master.indeterminate = selectedCount > 0 && selectedCount < totalItems;
    }

    var countEl = document.getElementById('checkoutSelectedCount');
    if (countEl) countEl.textContent = selectedCount;
    var qtyEl = document.getElementById('checkoutQtyTotal');
    if (qtyEl) qtyEl.textContent = selectedQty;

    var noteEl = document.getElementById('checkoutUnselectedNote');
    var noteNumEl = document.getElementById('checkoutUnselectedNum');
    if (noteEl) {
        var remain = totalItems - selectedCount;
        if (selectedCount > 0 && remain > 0) {
            noteEl.style.display = 'block';
            if (noteNumEl) noteNumEl.textContent = remain;
        } else {
            noteEl.style.display = 'none';
        }
    }

    var warnEl = document.getElementById('checkoutEmptyWarn');
    if (warnEl) warnEl.style.display = selectedCount === 0 ? 'block' : 'none';

    var btn = document.getElementById('btnConfirmPayment');
    if (btn) btn.disabled = selectedCount === 0;

    var subEl = document.getElementById('checkoutSubtotal');
    if (subEl) {
        subEl.setAttribute('data-val', subtotal);
        subEl.setAttribute('data-qty', selectedQty);
        subEl.textContent = subtotal.toLocaleString('vi-VN') + ' đ';
    }

    updateCheckoutCouponPreview();
}

function getCheckoutPayableAmount() {
    var totalEl = document.getElementById('checkoutTotal');
    if (totalEl && totalEl.hasAttribute('data-payable')) {
        return parseFloat(totalEl.getAttribute('data-payable')) || 0;
    }
    var subEl = document.getElementById('checkoutSubtotal');
    return subEl ? (parseFloat(subEl.getAttribute('data-val')) || 0) : 0;
}

function hashQrSeed(str) {
    var h = 2166136261 >>> 0;
    for (var i = 0; i < str.length; i++) {
        h ^= str.charCodeAt(i);
        h = Math.imul(h, 16777619) >>> 0;
    }
    return h >>> 0;
}

function makeSeededRng(seed) {
    var a = seed >>> 0;
    return function () {
        a |= 0;
        a = (a + 0x6D2B79F5) | 0;
        var t = Math.imul(a ^ (a >>> 15), 1 | a);
        t = (t + Math.imul(t ^ (t >>> 7), 61 | t)) ^ t;
        return ((t ^ (t >>> 14)) >>> 0) / 4294967296;
    };
}

function renderSimulatedWalletQr(method, amount, ref) {
    var container = document.getElementById('walletQrSvg');
    if (!container) return;

    var styles = {
        MOMO: { color: '#A50064', accent: '#D82D8B', badge: 'MoMo', head: 'MoMo QR', caption: 'Quét bằng App MoMo' },
        VNPAY: { color: '#005BAA', accent: '#ED1C24', badge: 'VNPAY', head: 'VNPAY-QR', caption: 'Quét bằng VNPAY / App NH' },
        ZALOPAY: { color: '#0068FF', accent: '#00BFA5', badge: 'ZaloPay', head: 'ZaloPay QR', caption: 'Quét bằng ZaloPay / Zalo' }
    };
    var st = styles[method];
    if (!st) return;

    var wrap = document.getElementById('walletQrWrap');
    var headEl = document.getElementById('walletQrHead');
    var capEl = document.getElementById('walletQrCaption');
    if (wrap) wrap.setAttribute('data-wallet', method);
    if (headEl) headEl.textContent = st.head;
    if (capEl) capEl.textContent = st.caption;

    var size = 25;
    var pad = 1;
    var grid = [];
    for (var r = 0; r < size; r++) {
        grid[r] = [];
        for (var c = 0; c < size; c++) grid[r][c] = 0;
    }
    var reserved = [];
    for (var r2 = 0; r2 < size; r2++) {
        reserved[r2] = [];
        for (var c2 = 0; c2 < size; c2++) reserved[r2][c2] = false;
    }

    function setFinder(row, col) {
        for (var dr = -1; dr <= 7; dr++) {
            for (var dc = -1; dc <= 7; dc++) {
                var rr = row + dr, cc = col + dc;
                if (rr < 0 || rr >= size || cc < 0 || cc >= size) continue;
                reserved[rr][cc] = true;
                var inOuter = dr >= 0 && dr <= 6 && dc >= 0 && dc <= 6;
                var isBorder = dr === 0 || dr === 6 || dc === 0 || dc === 6;
                var isInner = dr >= 2 && dr <= 4 && dc >= 2 && dc <= 4;
                grid[rr][cc] = (inOuter && (isBorder || isInner)) ? 1 : 0;
            }
        }
    }

    setFinder(0, 0);
    setFinder(0, size - 7);
    setFinder(size - 7, 0);

    // Alignment pattern (bottom-right)
    var ar = size - 9, ac = size - 9;
    for (var adr = 0; adr < 5; adr++) {
        for (var adc = 0; adc < 5; adc++) {
            var rr2 = ar + adr, cc2 = ac + adc;
            reserved[rr2][cc2] = true;
            var outer = (adr === 0 || adr === 4 || adc === 0 || adc === 4);
            var center = (adr === 2 && adc === 2);
            grid[rr2][cc2] = (outer || center) ? 1 : 0;
        }
    }

    // Timing patterns
    for (var i = 8; i < size - 8; i++) {
        reserved[6][i] = true;
        grid[6][i] = (i % 2 === 0) ? 1 : 0;
        reserved[i][6] = true;
        grid[i][6] = (i % 2 === 0) ? 1 : 0;
    }

    // Reserve center brand badge area
    var midStart = 9, midEnd = 15;
    for (var mr = midStart; mr <= midEnd; mr++) {
        for (var mc = midStart; mc <= midEnd; mc++) {
            reserved[mr][mc] = true;
            grid[mr][mc] = 0;
        }
    }

    // Deterministic data modules from wallet + amount + reference
    var rng = makeSeededRng(hashQrSeed(method + '|' + amount + '|' + ref + '|SMARTBOOKSTORE'));
    for (var y = 0; y < size; y++) {
        for (var x = 0; x < size; x++) {
            if (!reserved[y][x]) {
                grid[y][x] = rng() > 0.46 ? 1 : 0;
            }
        }
    }

    var ns = 'http://www.w3.org/2000/svg';
    var svg = document.createElementNS(ns, 'svg');
    var vb = size + pad * 2;
    svg.setAttribute('viewBox', '0 0 ' + vb + ' ' + vb);
    svg.setAttribute('width', '100%');
    svg.setAttribute('height', '100%');
    svg.style.display = 'block';

    var bg = document.createElementNS(ns, 'rect');
    bg.setAttribute('width', vb);
    bg.setAttribute('height', vb);
    bg.setAttribute('fill', '#ffffff');
    svg.appendChild(bg);

    for (var gy = 0; gy < size; gy++) {
        for (var gx = 0; gx < size; gx++) {
            if (grid[gy][gx] !== 1) continue;
            var rect = document.createElementNS(ns, 'rect');
            rect.setAttribute('x', gx + pad);
            rect.setAttribute('y', gy + pad);
            rect.setAttribute('width', '0.96');
            rect.setAttribute('height', '0.96');
            rect.setAttribute('rx', '0.18');
            var inFinder = (gy < 7 && gx < 7) || (gy < 7 && gx >= size - 7) || (gy >= size - 7 && gx < 7);
            rect.setAttribute('fill', inFinder ? st.color : '#0f172a');
            svg.appendChild(rect);
        }
    }

    // Center brand emblem
    var badgeBox = document.createElementNS(ns, 'rect');
    badgeBox.setAttribute('x', midStart + pad - 0.15);
    badgeBox.setAttribute('y', midStart + pad + 1.05);
    badgeBox.setAttribute('width', '7.3');
    badgeBox.setAttribute('height', '4.9');
    badgeBox.setAttribute('rx', '1.0');
    badgeBox.setAttribute('fill', '#ffffff');
    badgeBox.setAttribute('stroke', st.accent);
    badgeBox.setAttribute('stroke-width', '0.45');
    svg.appendChild(badgeBox);

    var badgeText = document.createElementNS(ns, 'text');
    badgeText.setAttribute('x', (vb / 2));
    badgeText.setAttribute('y', (vb / 2) + 0.65);
    badgeText.setAttribute('text-anchor', 'middle');
    badgeText.setAttribute('fill', st.color);
    badgeText.setAttribute('font-family', 'Arial, sans-serif');
    badgeText.setAttribute('font-weight', '800');
    badgeText.setAttribute('font-size', method === 'ZALOPAY' ? '1.65' : '1.95');
    badgeText.textContent = st.badge;
    svg.appendChild(badgeText);

    container.textContent = '';
    container.appendChild(svg);
}

function fillDemoTransactionCode() {
    var checked = document.querySelector('input[name="payment_method"]:checked');
    var method = checked ? checked.value : 'QR';
    var prefixMap = { QR: 'FT', MOMO: 'MM', VNPAY: 'VNP', ZALOPAY: 'ZP' };
    var prefix = prefixMap[method] || 'GD';
    var now = new Date();
    var pad2 = function (n) { return (n < 10 ? '0' : '') + n; };
    var rand = Math.floor(1000 + Math.random() * 9000);
    var code = prefix + String(now.getFullYear()).slice(-2) + pad2(now.getMonth() + 1) + pad2(now.getDate()) + rand;
    var inp = document.getElementById('transaction_code');
    if (inp) {
        inp.value = code;
        inp.focus();
        if (typeof showToast === 'function') showToast('Đã điền mã giao dịch mẫu: ' + code, 'success');
    }
}

function updateQrAmountAndUrl() {
    var amount = Math.max(0, Math.round(getCheckoutPayableAmount()));
    var amountFmt = amount.toLocaleString('vi-VN') + ' đ';

    var qrAmtEl = document.getElementById('qrAmountDisplay');
    if (qrAmtEl) qrAmtEl.textContent = amountFmt;
    var walletAmtEl = document.getElementById('walletAmountDisplay');
    if (walletAmtEl) walletAmtEl.textContent = amountFmt;

    var refEl = document.getElementById('transferRef');
    var ref = (refEl && refEl.value.trim()) ? refEl.value.trim() : 'SMARTBOOK';

    var checked = document.querySelector('input[name="payment_method"]:checked');
    if (checked && (checked.value === 'MOMO' || checked.value === 'VNPAY' || checked.value === 'ZALOPAY')) {
        renderSimulatedWalletQr(checked.value, amount, ref);
    }

    var img = document.getElementById('vietQrImg');
    if (!img) return;
    var nextSrc = 'https://img.vietqr.io/image/VCB-0123456789-compact2.png?amount=' + amount
        + '&addInfo=' + encodeURIComponent(ref)
        + '&accountName=' + encodeURIComponent('SMART BOOKSTORE');

    if (img.getAttribute('src') !== nextSrc) {
        var fb = document.getElementById('vietQrFallback');
        if (fb) fb.style.display = 'none';
        img.style.display = 'block';
        img.setAttribute('src', nextSrc);
    }
}

function updatePaymentMethodUI() {
    var checked = document.querySelector('input[name="payment_method"]:checked');
    if (!checked) return;
    var method = checked.value;

    document.querySelectorAll('.pm-option').forEach(function (lbl) {
        lbl.classList.toggle('is-active', lbl.getAttribute('data-pm') === method);
    });

    var qrBox = document.getElementById('qrInfoBox');
    var walletBox = document.getElementById('walletInfoBox');
    var txGroup = document.getElementById('transactionCodeGroup');
    var cardBox = document.getElementById('cardInfoBox');

    var isQr = method === 'QR';
    var isWallet = (method === 'MOMO' || method === 'VNPAY' || method === 'ZALOPAY');
    var isCard = (method === 'VISA' || method === 'MASTERCARD');

    if (qrBox) qrBox.style.display = isQr ? 'block' : 'none';
    if (walletBox) walletBox.style.display = isWallet ? 'block' : 'none';
    if (txGroup) txGroup.style.display = (isQr || isWallet) ? 'block' : 'none';
    if (cardBox) cardBox.style.display = isCard ? 'block' : 'none';

    var txInp = document.getElementById('transaction_code');
    if (txInp) {
        var placeholders = {
            QR: 'Ví dụ: FT2612009988',
            MOMO: 'Ví dụ: MM2612001234',
            VNPAY: 'Ví dụ: VNP2612005678',
            ZALOPAY: 'Ví dụ: ZP2612008899'
        };
        if (placeholders[method]) txInp.placeholder = placeholders[method];
    }

    if (isWallet) {
        var titleEl = document.getElementById('walletPanelTitle');
        var nameEl = document.getElementById('walletNameDisplay');
        var accEl = document.getElementById('walletAccountDisplay');
        var walletMeta = {
            MOMO: { title: 'Thanh toán qua ví điện tử MoMo', name: 'SMART BOOKSTORE (MoMo)', acc: '0988 123 456', cls: 'pm-panel pm-panel-momo' },
            VNPAY: { title: 'Thanh toán qua VNPAY / VNPAY-QR', name: 'SMART BOOKSTORE (VNPAY)', acc: 'VNPAY-SMARTBOOK', cls: 'pm-panel pm-panel-vnpay' },
            ZALOPAY: { title: 'Thanh toán qua ví ZaloPay', name: 'SMART BOOKSTORE (ZaloPay)', acc: '0988 123 456', cls: 'pm-panel pm-panel-zalo' }
        };
        var info = walletMeta[method];
        if (info) {
            if (titleEl) titleEl.textContent = info.title;
            if (nameEl) nameEl.textContent = info.name;
            if (accEl) accEl.textContent = info.acc;
            if (walletBox) walletBox.className = info.cls;
        }
    }

    if (isCard) {
        var cardTitleEl = document.getElementById('cardPanelTitle');
        if (cardTitleEl) {
            cardTitleEl.textContent = method === 'VISA'
                ? 'Thông tin thẻ quốc tế Visa'
                : 'Thông tin thẻ quốc tế Mastercard';
        }
    }

    updateQrAmountAndUrl();
}

function copyPaymentText(text, btn) {
    var done = function () {
        if (typeof showToast === 'function') showToast('Đã sao chép: ' + text, 'success');
        if (btn) {
            var old = btn.textContent;
            btn.textContent = 'Đã chép!';
            setTimeout(function () { btn.textContent = old; }, 1400);
        }
    };
    if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(text).then(done).catch(function () {
            var ta = document.createElement('textarea');
            ta.value = text;
            document.body.appendChild(ta);
            ta.select();
            try { document.execCommand('copy'); } catch (e) {}
            document.body.removeChild(ta);
            done();
        });
    } else {
        var ta = document.createElement('textarea');
        ta.value = text;
        document.body.appendChild(ta);
        ta.select();
        try { document.execCommand('copy'); } catch (e) {}
        document.body.removeChild(ta);
        done();
    }
}

function formatCardNumber(input) {
    var digits = (input.value || '').replace(/\D+/g, '').slice(0, 19);
    var parts = digits.match(/.{1,4}/g);
    input.value = parts ? parts.join(' ') : digits;
}

function formatCardExpiry(input) {
    var digits = (input.value || '').replace(/\D+/g, '').slice(0, 4);
    if (digits.length >= 3) {
        input.value = digits.slice(0, 2) + '/' + digits.slice(2);
    } else {
        input.value = digits;
    }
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

    // Payment method UI state restore
    if (document.querySelector('input[name="payment_method"]')) {
        updatePaymentMethodUI();
    }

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

function normalizeAddrVN(text) {
    return String(text || '').toLowerCase()
        .replace(/[àáảãạăằắẳẵặâầấẩẫậ]/g, 'a')
        .replace(/[èéẻẽẹêềếểễệ]/g, 'e')
        .replace(/[ìíỉĩị]/g, 'i')
        .replace(/[òóỏõọôồốổỗộơờớởỡợ]/g, 'o')
        .replace(/[ùúủũụưừứửữự]/g, 'u')
        .replace(/[ỳýỷỹỵ]/g, 'y')
        .replace(/đ/g, 'd');
}

function detectShippingZoneJS(address) {
    var norm = normalizeAddrVN(address).trim();
    if (!norm) return 'inner_hcm';
    var outerKws = ['binh chanh', 'cu chi', 'hoc mon', 'nha be', 'can gio'];
    for (var i = 0; i < outerKws.length; i++) {
        if (norm.indexOf(outerKws[i]) !== -1) return 'outer_hcm';
    }
    var innerKws = ['tp.hcm', 'tphcm', 'tp hcm', 'ho chi minh', 'sai gon', 'saigon', 'thu duc', 'binh thanh', 'phu nhuan', 'tan binh', 'tan phu', 'go vap', 'binh tan'];
    for (var j = 0; j < innerKws.length; j++) {
        if (norm.indexOf(innerKws[j]) !== -1) return 'inner_hcm';
    }
    if (/(?:^|[^a-z])(?:quan|q\.?)\s*(?:[1-9]|1[0-2])(?:$|[^0-9])/.test(norm)) {
        return 'inner_hcm';
    }
    return 'province';
}

function calculateShippingFeeJS(subtotal, totalQty, zone, method) {
    var FREE_THRESHOLD = 250000;
    var BASE = { inner_hcm: 15000, outer_hcm: 22000, province: 30000 };
    var EXPRESS = { inner_hcm: 15000, outer_hcm: 20000, province: 20000 };
    var LABELS = { inner_hcm: 'Nội thành TP.HCM', outer_hcm: 'Ngoại thành TP.HCM', province: 'Tỉnh / TP khác' };

    if (subtotal <= 0 || totalQty <= 0) {
        return { fee: 0, baseFee: 0, weightFee: 0, expressFee: 0, isFree: false, amountToFree: FREE_THRESHOLD, zoneLabel: LABELS[zone] || LABELS.inner_hcm };
    }

    var baseFee = BASE[zone] || 30000;
    var extraQty = Math.max(0, totalQty - 3);
    var weightFee = Math.min(30000, extraQty * 3000);
    var expressFee = (method === 'express') ? (EXPRESS[zone] || 20000) : 0;
    var isFreeEligible = subtotal >= FREE_THRESHOLD;
    var finalFee = isFreeEligible ? (method === 'express' ? expressFee : 0) : (baseFee + weightFee + expressFee);

    return {
        fee: finalFee,
        baseFee: baseFee,
        weightFee: weightFee,
        expressFee: expressFee,
        extraQty: extraQty,
        isFreeEligible: isFreeEligible,
        amountToFree: Math.max(0, FREE_THRESHOLD - subtotal),
        zoneLabel: LABELS[zone] || LABELS.inner_hcm,
        method: method
    };
}

function updateCheckoutCouponPreview() {
    var inp = document.getElementById('coupon_code');
    var subEl = document.getElementById('checkoutSubtotal');
    var discRow = document.getElementById('discountRow');
    var discLbl = document.getElementById('discountLabel');
    var discVal = document.getElementById('checkoutDiscount');
    var shipFeeEl = document.getElementById('checkoutShippingFee');
    var shipBreakEl = document.getElementById('shippingBreakdown');
    var freeNoteEl = document.getElementById('freeShipProgress');
    var totalEl = document.getElementById('checkoutTotal');
    var hintEl = document.getElementById('couponHint');
    if (!subEl || !totalEl) return;

    var subtotal = parseFloat(subEl.getAttribute('data-val')) || 0;
    var totalQty = parseInt(subEl.getAttribute('data-qty'), 10) || 0;

    var zoneSel = document.getElementById('shipping_zone');
    var zone = zoneSel ? zoneSel.value : 'inner_hcm';
    var shipRadio = document.querySelector('input[name="shipping_method"]:checked');
    var shipMethod = shipRadio ? shipRadio.value : 'standard';

    document.querySelectorAll('.ship-option').forEach(function (lbl) {
        lbl.classList.toggle('is-active', lbl.getAttribute('data-ship') === shipMethod);
    });

    var ship = calculateShippingFeeJS(subtotal, totalQty, zone, shipMethod);
    if (shipFeeEl) {
        if (subtotal <= 0) {
            shipFeeEl.textContent = '0 đ';
            shipFeeEl.style.color = '';
        } else if (ship.fee <= 0) {
            shipFeeEl.textContent = 'Miễn phí';
            shipFeeEl.style.color = '#16a34a';
        } else {
            shipFeeEl.textContent = ship.fee.toLocaleString('vi-VN') + ' đ';
            shipFeeEl.style.color = '';
        }
    }

    if (shipBreakEl) {
        if (subtotal <= 0) {
            shipBreakEl.textContent = '';
        } else {
            var parts = [ship.zoneLabel];
            if (ship.isFreeEligible && shipMethod === 'standard') {
                parts.push('Miễn phí giao tiêu chuẩn (đơn ≥ 250k)');
            } else if (ship.isFreeEligible && shipMethod === 'express') {
                parts.push('Đã miễn phí cơ bản, chỉ phụ thu giao nhanh +' + ship.expressFee.toLocaleString('vi-VN') + ' đ');
            } else {
                parts.push('Cơ bản ' + ship.baseFee.toLocaleString('vi-VN') + ' đ');
                if (ship.weightFee > 0) parts.push('phụ phí ' + ship.extraQty + ' cuốn +' + ship.weightFee.toLocaleString('vi-VN') + ' đ');
                if (ship.expressFee > 0) parts.push('giao nhanh +' + ship.expressFee.toLocaleString('vi-VN') + ' đ');
            }
            shipBreakEl.textContent = parts.join(' • ');
        }
    }

    if (freeNoteEl) {
        if (subtotal > 0 && ship.amountToFree > 0) {
            freeNoteEl.style.display = 'block';
            freeNoteEl.className = 'ship-free-note';
            freeNoteEl.textContent = '🚚 Mua thêm ' + ship.amountToFree.toLocaleString('vi-VN') + ' đ để được miễn phí giao hàng tiêu chuẩn!';
        } else if (subtotal >= 250000) {
            freeNoteEl.style.display = 'block';
            freeNoteEl.className = 'ship-free-note is-done';
            freeNoteEl.textContent = '🎉 Đơn hàng đủ điều kiện miễn phí giao hàng tiêu chuẩn!';
        } else {
            freeNoteEl.style.display = 'none';
        }
    }

    var code = inp ? inp.value.trim().toUpperCase() : '';
    var bookDiscount = 0;
    var shipDiscount = 0;
    var hint = '';
    var labelText = 'Giảm giá voucher:';

    if (subtotal <= 0) {
        bookDiscount = 0;
        shipDiscount = 0;
        hint = '';
    } else if (code === 'UIT10') {
        bookDiscount = Math.min(50000, Math.round(subtotal * 0.10));
        hint = '✓ Áp dụng UIT10: giảm 10% tiền sách (tối đa 50.000 đ)';
    } else if (code === 'FREESHIP') {
        if (subtotal < 150000) {
            hint = 'Mã FREESHIP yêu cầu đơn tối thiểu 150.000 đ';
        } else if (ship.fee <= 0) {
            hint = 'Đơn đã được miễn phí giao hàng — thử mã UIT10 hoặc BOOK50K nhé!';
        } else {
            shipDiscount = Math.min(25000, ship.fee);
            labelText = 'Hỗ trợ phí ship (FREESHIP):';
            hint = '✓ Áp dụng FREESHIP: giảm ' + shipDiscount.toLocaleString('vi-VN') + ' đ phí giao hàng';
        }
    } else if (code === 'BOOK50K') {
        if (subtotal >= 300000) {
            bookDiscount = 50000;
            hint = '✓ Áp dụng BOOK50K: giảm 50.000 đ tiền sách';
        } else {
            hint = 'Mã BOOK50K yêu cầu đơn tối thiểu 300.000 đ';
        }
    } else if (code !== '') {
        hint = 'Mã chưa hợp lệ (thử: UIT10, FREESHIP, BOOK50K)';
    }

    var totalDiscount = bookDiscount + shipDiscount;
    if (discRow && discVal) {
        discRow.style.display = totalDiscount > 0 ? 'flex' : 'none';
        if (discLbl) discLbl.textContent = labelText;
        discVal.textContent = '-' + totalDiscount.toLocaleString('vi-VN') + ' đ';
    }

    var finalPayable = Math.max(0, subtotal - bookDiscount) + Math.max(0, ship.fee - shipDiscount);
    totalEl.setAttribute('data-payable', finalPayable);
    totalEl.textContent = finalPayable.toLocaleString('vi-VN') + ' đ';
    if (hintEl) {
        hintEl.textContent = hint;
        hintEl.style.color = totalDiscount > 0 ? '#16a34a' : '#d97706';
    }
    if (typeof updateQrAmountAndUrl === 'function') {
        updateQrAmountAndUrl();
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

    var cartQtyInputs = document.querySelectorAll('.cart-qty-input');
    if (cartQtyInputs.length) {
        cartQtyInputs.forEach(function (qInp) {
            qInp.addEventListener('input', updateCartSelectionSummary);
            qInp.addEventListener('change', function () {
                var max = parseInt(qInp.getAttribute('max'), 10) || 0;
                var val = parseInt(qInp.value, 10) || 1;
                if (val < 1) val = 1;
                if (max > 0 && val > max) val = max;
                qInp.value = val;
                updateCartSelectionSummary();
            });
        });
        updateCartSelectionSummary();
    }

    if (document.querySelectorAll('.checkout-item-check').length) {
        updateCheckoutSelection();
    }

    var addrInp = document.getElementById('shipping_address');
    var zoneSel = document.getElementById('shipping_zone');
    if (addrInp && zoneSel) {
        addrInp.addEventListener('input', function () {
            if (!window._manualShippingZone) {
                var detected = detectShippingZoneJS(addrInp.value);
                if (zoneSel.value !== detected) {
                    zoneSel.value = detected;
                    var hint = document.getElementById('shippingZoneHint');
                    var names = { inner_hcm: 'Nội thành TP.HCM', outer_hcm: 'Ngoại thành TP.HCM', province: 'Tỉnh / TP khác' };
                    if (hint) hint.textContent = 'Đã tự nhận diện: ' + (names[detected] || '') + ' (có thể chọn lại).';
                }
            }
            updateCheckoutCouponPreview();
        });
    }
});
