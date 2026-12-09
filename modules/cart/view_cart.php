<?php
if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

// Xử lý cập nhật số lượng giỏ hàng (cả AJAX lẫn submit form truyền thống)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['qty']) && is_array($_POST['qty'])) {
    $isAjax = !empty($_POST['ajax']);
    $postedIds = array_values(array_filter(array_map('intval', array_keys($_POST['qty'])), static function ($v) {
        return $v > 0;
    }));
    $stockMap = [];
    if (!empty($postedIds)) {
        $idListPost = implode(',', $postedIds);
        $sRes = mysqli_query($conn, "SELECT id, price, stock FROM tbl_product WHERE id IN ($idListPost)");
        if ($sRes) {
            while ($sRow = mysqli_fetch_assoc($sRes)) {
                $stockMap[(int)$sRow['id']] = [
                    'price' => (float)$sRow['price'],
                    'stock' => (int)$sRow['stock'],
                ];
            }
        }
    }

    foreach ($_POST['qty'] as $pid => $q) {
        $pid = (int)$pid;
        $q = (int)$q;
        if ($q <= 0 || !isset($stockMap[$pid]) || $stockMap[$pid]['stock'] <= 0) {
            unset($_SESSION['cart'][$pid]);
        } else {
            $_SESSION['cart'][$pid] = min($stockMap[$pid]['stock'], $q);
        }
    }

    if ($isAjax) {
        while (ob_get_level() > 0) {
            ob_end_clean();
        }
        header('Content-Type: application/json; charset=UTF-8');

        $itemsPayload = [];
        $grand = 0.0;
        $totalCount = 0;

        if (!empty($_SESSION['cart'])) {
            $curIds = implode(',', array_map('intval', array_keys($_SESSION['cart'])));
            if ($curIds !== '') {
                $cRes = mysqli_query($conn, "SELECT id, price, stock FROM tbl_product WHERE id IN ($curIds)");
                if ($cRes) {
                    while ($cRow = mysqli_fetch_assoc($cRes)) {
                        $cpid = (int)$cRow['id'];
                        $cqty = min((int)$cRow['stock'], max(1, (int)($_SESSION['cart'][$cpid] ?? 0)));
                        if ($cqty <= 0) {
                            unset($_SESSION['cart'][$cpid]);
                            continue;
                        }
                        $_SESSION['cart'][$cpid] = $cqty;
                        $sub = (float)$cRow['price'] * $cqty;
                        $grand += $sub;
                        $totalCount += $cqty;
                        $itemsPayload[$cpid] = [
                            'qty' => $cqty,
                            'stock' => (int)$cRow['stock'],
                            'subtotal' => $sub,
                            'subtotalFormatted' => format_price($sub),
                        ];
                    }
                }
            }
        }

        echo json_encode([
            'ok' => true,
            'items' => $itemsPayload,
            'grandTotal' => $grand,
            'grandTotalFormatted' => format_price($grand),
            'cartCount' => $totalCount,
        ]);
        exit;
    }

    set_flash('success', 'Đã cập nhật số lượng giỏ hàng.');
    redirect_to('index.php?mod=cart');
}

$cartItems = [];
$grandTotal = 0;

if (!empty($_SESSION['cart'])) {
    $ids = array_map('intval', array_keys($_SESSION['cart']));
    $idList = implode(',', $ids);
    if ($idList !== '') {
        $res = mysqli_query($conn, "SELECT id, name, price, photo, stock FROM tbl_product WHERE id IN ($idList)");
        if ($res) {
            while ($row = mysqli_fetch_assoc($res)) {
                $pid = (int)$row['id'];
                $qty = min((int)$row['stock'], max(1, (int)$_SESSION['cart'][$pid]));
                if ($qty <= 0) {
                    unset($_SESSION['cart'][$pid]);
                    continue;
                }
                $_SESSION['cart'][$pid] = $qty;
                $sub = (float)$row['price'] * $qty;
                $grandTotal += $sub;
                $row['cart_qty'] = $qty;
                $row['subtotal'] = $sub;
                $cartItems[] = $row;
            }
        }
    }
}
?>
<div class="panel">
    <div class="steps-bar">
        <span class="step-pill active">1. Giỏ hàng</span>
        <span>&rarr;</span>
        <span class="step-pill">2. Thông tin đặt hàng</span>
        <span>&rarr;</span>
        <span class="step-pill">3. Hoàn tất</span>
    </div>
    <div class="section-header">
        <h2 class="section-title">Giỏ Hàng Của Bạn</h2>
        <?php if (!empty($cartItems)): ?>
            <a href="index.php?mod=cart&act=del_cart&all=1" class="btn btn-outline btn-sm" onclick="return confirm('Xóa toàn bộ giỏ hàng?')">Xóa tất cả</a>
        <?php endif; ?>
    </div>

    <?php if (empty($cartItems)): ?>
        <div class="alert alert-info">Giỏ hàng của bạn hiện đang trống.</div>
        <a href="index.php?mod=product" class="btn btn-primary">Tiếp tục mua sắm Laptop</a>
    <?php else: ?>
        <form method="POST" action="index.php?mod=cart" id="cartForm">
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Sản phẩm</th>
                            <th>Đơn giá</th>
                            <th style="width:155px;">Số lượng</th>
                            <th>Thành tiền</th>
                            <th style="width:80px;">Xóa</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($cartItems as $item):
                            $pid = (int)$item['id'];
                            $stock = (int)$item['stock'];
                            $cQty = (int)$item['cart_qty'];
                        ?>
                        <tr class="cart-row" data-pid="<?php echo $pid; ?>" data-price="<?php echo (float)$item['price']; ?>" data-stock="<?php echo $stock; ?>">
                            <td>
                                <div style="display:flex;align-items:center;gap:12px;">
                                    <img src="<?php echo e($item['photo']); ?>" alt="" style="width:64px;height:46px;object-fit:cover;border-radius:6px;border:1px solid #e2e8f0;" />
                                    <div>
                                        <a href="index.php?mod=product&act=detail&id=<?php echo $pid; ?>" style="font-weight:700;color:#0f172a;">
                                            <?php echo e($item['name']); ?>
                                        </a>
                                        <div style="font-size:12px;color:#64748b;">Còn lại: <?php echo $stock; ?> máy</div>
                                    </div>
                                </div>
                            </td>
                            <td style="font-weight:600;white-space:nowrap;"><?php echo format_price($item['price']); ?></td>
                            <td>
                                <div class="qty-stepper cart-qty-stepper">
                                    <button type="button" class="cart-qty-dec" aria-label="Giảm số lượng">-</button>
                                    <input type="number" name="qty[<?php echo $pid; ?>]" class="cart-qty-input" value="<?php echo $cQty; ?>" min="1" max="<?php echo $stock; ?>" aria-label="Số lượng" />
                                    <button type="button" class="cart-qty-inc" aria-label="Tăng số lượng">+</button>
                                </div>
                            </td>
                            <td class="cart-item-subtotal" style="font-weight:700;color:#ef4444;white-space:nowrap;"><?php echo format_price($item['subtotal']); ?></td>
                            <td>
                                <a href="index.php?mod=cart&act=del_cart&id=<?php echo $pid; ?>" class="btn btn-danger btn-sm" onclick="return confirm('Xóa sản phẩm này?')">Xóa</a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <div style="display:flex;justify-content:space-between;align-items:center;margin-top:20px;flex-wrap:wrap;gap:14px;">
                <div style="display:flex;gap:10px;">
                    <a href="index.php?mod=product" class="btn btn-outline">&larr; Mua thêm Laptop</a>
                    <button type="submit" class="btn btn-outline">Cập nhật giỏ hàng</button>
                </div>
                <div style="text-align:right;">
                    <div style="font-size:15px;margin-bottom:8px;">
                        Tổng thanh toán: <strong id="cartGrandTotal" style="font-size:20px;color:#ef4444;"><?php echo format_price($grandTotal); ?></strong>
                    </div>
                    <a href="index.php?mod=cart&act=checkout" class="btn btn-success">Tiến hành đặt hàng &rarr;</a>
                </div>
            </div>
        </form>

        <script>
        (function() {
            var form = document.getElementById('cartForm');
            if (!form) return;

            var grandEl = document.getElementById('cartGrandTotal');
            var badgeEl = document.querySelector('.cart-badge');
            var syncTimer = null;

            function formatVnd(amount) {
                var n = Math.round(Number(amount) || 0);
                return String(n).replace(/\B(?=(\d{3})+(?!\d))/g, '.') + ' đ';
            }

            function clampQty(val, stock) {
                var q = parseInt(val, 10);
                if (isNaN(q) || q < 1) q = 1;
                if (stock > 0 && q > stock) q = stock;
                return q;
            }

            function updateTotalsLocally() {
                var rows = form.querySelectorAll('tr.cart-row');
                var grand = 0;
                var count = 0;
                rows.forEach(function(row) {
                    var price = parseFloat(row.getAttribute('data-price')) || 0;
                    var stock = parseInt(row.getAttribute('data-stock'), 10) || 1;
                    var input = row.querySelector('.cart-qty-input');
                    var subEl = row.querySelector('.cart-item-subtotal');
                    if (!input) return;
                    var qty = clampQty(input.value, stock);
                    input.value = qty;
                    var sub = price * qty;
                    grand += sub;
                    count += qty;
                    if (subEl) subEl.textContent = formatVnd(sub);
                });
                if (grandEl) grandEl.textContent = formatVnd(grand);
                if (badgeEl) badgeEl.textContent = String(count);
            }

            function syncCartToServer() {
                var fd = new FormData(form);
                fd.append('ajax', '1');
                fetch('index.php?mod=cart', {
                    method: 'POST',
                    body: fd,
                    credentials: 'same-origin'
                })
                .then(function(res) { return res.ok ? res.json() : null; })
                .then(function(data) {
                    if (!data || !data.ok) return;
                    if (data.items) {
                        Object.keys(data.items).forEach(function(pid) {
                            var info = data.items[pid];
                            var row = form.querySelector('tr.cart-row[data-pid="' + pid + '"]');
                            if (!row) return;
                            var input = row.querySelector('.cart-qty-input');
                            var subEl = row.querySelector('.cart-item-subtotal');
                            if (input) input.value = info.qty;
                            if (subEl) subEl.textContent = info.subtotalFormatted;
                        });
                    }
                    if (grandEl && data.grandTotalFormatted) grandEl.textContent = data.grandTotalFormatted;
                    if (badgeEl && typeof data.cartCount === 'number') badgeEl.textContent = String(data.cartCount);
                })
                .catch(function() {});
            }

            function scheduleSync(delay) {
                clearTimeout(syncTimer);
                syncTimer = setTimeout(syncCartToServer, delay);
            }

            form.addEventListener('click', function(e) {
                var btn = e.target && e.target.closest ? e.target.closest('.cart-qty-dec, .cart-qty-inc') : null;
                if (!btn) return;
                var row = btn.closest('tr.cart-row');
                if (!row) return;
                var input = row.querySelector('.cart-qty-input');
                var stock = parseInt(row.getAttribute('data-stock'), 10) || 1;
                if (!input) return;
                var cur = clampQty(input.value, stock);
                var next = btn.classList.contains('cart-qty-inc') ? cur + 1 : cur - 1;
                input.value = clampQty(next, stock);
                updateTotalsLocally();
                scheduleSync(120);
            });

            form.addEventListener('input', function(e) {
                if (!e.target || !e.target.classList.contains('cart-qty-input')) return;
                updateTotalsLocally();
                scheduleSync(250);
            });

            form.addEventListener('change', function(e) {
                if (!e.target || !e.target.classList.contains('cart-qty-input')) return;
                updateTotalsLocally();
                scheduleSync(0);
            });
        })();
        </script>
    <?php endif; ?>
</div>
