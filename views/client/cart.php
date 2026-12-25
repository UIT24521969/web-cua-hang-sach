<?php
$cart = $cart ?? [];
$selectedIds = isset($selectedIds) && is_array($selectedIds)
    ? array_map('intval', $selectedIds)
    : array_map('intval', array_keys($cart));
$allChecked = !empty($cart) && count($selectedIds) === count($cart);
?>

<div class="page-head">
    <h2 class="page-title">🛒 Giỏ Hàng Của Bạn</h2>
    <?php if (!empty($cart)): ?>
        <form action="index.php?action=remove-from-cart" method="POST" style="margin: 0;"
              onsubmit="return confirm('Bạn có chắc muốn xóa toàn bộ giỏ hàng?');">
            <?= csrf_field() ?>
            <input type="hidden" name="clear" value="1">
            <button type="submit" class="btn btn-danger btn-sm">🗑️ Xóa tất cả</button>
        </form>
    <?php endif; ?>
</div>

<?php if (empty($cart)): ?>
    <div class="card">
        <div class="card-body text-center" style="padding: 56px 20px;">
            <div style="font-size: 46px; margin-bottom: 10px;">🛍️</div>
            <h3 style="margin: 0 0 8px;">Giỏ hàng của bạn đang trống</h3>
            <p class="text-muted">Hãy khám phá thêm nhiều đầu sách hay tại Smart Bookstore nhé!</p>
            <a href="index.php" class="btn btn-primary btn-lg" style="margin-top: 8px;">← Tiếp tục chọn sách</a>
        </div>
    </div>
<?php else: ?>
    <form action="index.php?action=update-cart" method="POST" id="cartUpdateForm">
        <?= csrf_field() ?>
        <input type="hidden" name="has_selection_form" value="1">
        <div class="card" style="margin-bottom: 20px;">
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th class="text-center" style="width: 44px;">
                                <input type="checkbox" id="cartSelectAll" class="item-check"
                                       title="Chọn tất cả" aria-label="Chọn tất cả sách"
                                       <?= $allChecked ? 'checked' : '' ?>
                                       onchange="toggleAllCartItems(this)">
                            </th>
                            <th>Sách</th>
                            <th class="text-right">Đơn giá</th>
                            <th class="text-center">Số lượng</th>
                            <th class="text-right">Thành tiền</th>
                            <th class="text-center">Xóa</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $selectedTotal = 0; $selectedCount = 0; ?>
                        <?php foreach ($cart as $id => $item):
                            $id = (int)$id;
                            $sub = (float)$item['price'] * (int)$item['quantity'];
                            $isChecked = in_array($id, $selectedIds, true);
                            if ($isChecked) {
                                $selectedTotal += $sub;
                                $selectedCount++;
                            }
                            $maxStock = (int)($item['stock'] ?? 99);
                        ?>
                            <tr class="cart-row<?= $isChecked ? '' : ' is-unselected' ?>" data-cart-row="<?= $id ?>">
                                <td class="text-center">
                                    <input type="checkbox" name="selected_ids[]" value="<?= $id ?>"
                                           class="item-check cart-item-check"
                                           data-id="<?= $id ?>"
                                           data-price="<?= (float)$item['price'] ?>"
                                           data-max="<?= $maxStock ?>"
                                           aria-label="Chọn <?= e($item['title']) ?>"
                                           <?= $isChecked ? 'checked' : '' ?>
                                           onchange="updateCartSelectionSummary()">
                                </td>
                                <td>
                                    <div style="display: flex; align-items: center; gap: 12px;">
                                        <img src="<?= e(book_cover_url($item['cover_image'] ?? '')) ?>" alt="<?= e($item['title']) ?>"
                                             style="width: 48px; height: 64px; object-fit: cover; border-radius: 5px;">
                                        <div>
                                            <a href="index.php?action=detail&id=<?= $id ?>" style="font-weight: 700; color: #0f172a; text-decoration: none;">
                                                <?= e($item['title']) ?>
                                            </a>
                                            <div class="text-muted" style="font-size: 12.5px;">
                                                <?= e($item['author'] ?? '') ?>
                                                <span class="badge badge-processing" style="margin-left: 6px;">Còn <?= $maxStock ?></span>
                                            </div>
                                        </div>
                                    </div>
                                </td>
                                <td class="text-right"><?= format_vnd($item['price']) ?></td>
                                <td class="text-center">
                                    <div class="qty-control">
                                        <button type="button" class="qty-btn" onclick="changeQty(<?= $id ?>, -1, <?= $maxStock ?>)">-</button>
                                        <input type="number" id="qty_<?= $id ?>" name="quantities[<?= $id ?>]"
                                               value="<?= (int)$item['quantity'] ?>" min="1" max="<?= $maxStock ?>" class="qty-input cart-qty-input">
                                        <button type="button" class="qty-btn" onclick="changeQty(<?= $id ?>, 1, <?= $maxStock ?>)">+</button>
                                    </div>
                                </td>
                                <td class="text-right" id="cartSub_<?= $id ?>" style="font-weight: 700; color: #0f172a;"><?= format_vnd($sub) ?></td>
                                <td class="text-center">
                                    <button type="submit" form="removeItem_<?= $id ?>" class="btn btn-danger btn-sm">✕</button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card">
            <div class="card-body" style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 16px;">
                <div style="display: flex; gap: 10px; flex-wrap: wrap;">
                    <a href="index.php" class="btn btn-outline">← Tiếp tục mua sách</a>
                    <button type="submit" class="btn btn-navy">🔄 Cập nhật số lượng</button>
                </div>
                <div style="display: flex; align-items: center; gap: 18px; flex-wrap: wrap;">
                    <div class="text-right">
                        <div class="text-muted" style="font-size: 12px;">
                            Tổng thanh toán (<span id="cartSelectedCount"><?= $selectedCount ?></span>/<?= count($cart) ?> sản phẩm đã chọn):
                        </div>
                        <div id="cartSelectedTotal" style="font-size: 22px; font-weight: 800; color: #dc2626;"><?= format_vnd($selectedTotal) ?></div>
                        <div id="cartUnselectedNote" class="text-muted" style="font-size: 11.5px; <?= $selectedCount < count($cart) && $selectedCount > 0 ? '' : 'display:none;' ?>">
                            <?= count($cart) - $selectedCount ?> sách không chọn sẽ giữ lại trong giỏ.
                        </div>
                    </div>
                    <button type="submit" name="from_cart" value="1" formaction="index.php?action=payment"
                            id="cartCheckoutBtn" class="btn btn-success btn-lg"
                            <?= $selectedCount === 0 ? 'disabled' : '' ?>>
                        Tiến hành thanh toán →
                    </button>
                </div>
            </div>
        </div>
    </form>

    <?php foreach ($cart as $id => $item): ?>
        <form id="removeItem_<?= (int)$id ?>" action="index.php?action=remove-from-cart" method="POST" style="display: none;">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= (int)$id ?>">
        </form>
    <?php endforeach; ?>
<?php endif; ?>
