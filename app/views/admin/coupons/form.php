<?php
$value = static fn(string $key): string => htmlspecialchars($form[$key] ?? '');
$percent = $form['discount_type'] === 'percent';
?>
<div class="row">
    <div class="col-lg-9 col-xl-8">
        <div class="card">
            <div class="card-body">
                <h1 class="h4 mb-2">Tạo mã giảm giá</h1>
                <p class="text-muted mb-4">Mã có hiệu lực ngay sau khi lưu. Mỗi tài khoản có thể dùng mã này một lần khi đặt mua phụ kiện.</p>

                <form method="post" action="<?= ADMIN_URL ?>coupons/save">
                    <input type="hidden" name="_csrf" value="<?= Auth::csrfToken() ?>">

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="coupon-code" class="form-label">Mã giảm giá</label>
                            <input id="coupon-code" name="code" class="form-control" maxlength="40" pattern="[A-Za-z0-9_\-]{1,40}"
                                   required spellcheck="false" autocomplete="off" aria-describedby="coupon-code-help" value="<?= $value('code') ?>" placeholder="VD: DEMOT4-01">
                            <small id="coupon-code-help" class="form-text text-muted">Dùng chữ cái, số, dấu gạch ngang hoặc gạch dưới.</small>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="coupon-expiration" class="form-label">Hết hạn (giờ Việt Nam)</label>
                            <input id="coupon-expiration" name="expires_at" type="datetime-local" class="form-control" required value="<?= $value('expires_at') ?>">
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="coupon-type" class="form-label">Loại giảm giá</label>
                            <select id="coupon-type" name="discount_type" class="form-select">
                                <option value="fixed" <?= $percent ? '' : 'selected' ?>>Theo số tiền (đ)</option>
                                <option value="percent" <?= $percent ? 'selected' : '' ?>>Theo phần trăm (%)</option>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="coupon-discount" id="coupon-discount-label" class="form-label">Giá trị giảm</label>
                            <input id="coupon-discount" name="discount_value" type="number" class="form-control"
                                   min="1" max="<?= $maxMoney ?>" required value="<?= $value('discount_value') ?>">
                        </div>
                    </div>

                    <div id="coupon-cap-field" class="mb-3">
                        <label for="coupon-cap" class="form-label">Mức giảm tối đa (đ)</label>
                        <input id="coupon-cap" name="max_discount" type="number" class="form-control"
                               min="1" max="<?= $maxMoney ?>" value="<?= $value('max_discount') ?>">
                        <small class="form-text text-muted">Chỉ dùng với mã theo phần trăm. Để trống nếu không đặt mức tối đa.</small>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="coupon-minimum" class="form-label">Giá trị đơn tối thiểu (đ)</label>
                            <input id="coupon-minimum" name="min_order_amount" type="number" class="form-control"
                                   min="0" max="<?= $maxMoney ?>" value="<?= $value('min_order_amount') ?>">
                            <small class="form-text text-muted">Nhập 0 nếu không yêu cầu giá trị tối thiểu.</small>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="coupon-quota" class="form-label">Giới hạn lượt dùng</label>
                            <input id="coupon-quota" name="usage_limit" type="number" class="form-control"
                                   min="1" max="<?= $maxUsage ?>" value="<?= $value('usage_limit') ?>">
                            <small class="form-text text-muted">Tính cho mọi tài khoản. Để trống nếu không giới hạn tổng lượt.</small>
                        </div>
                    </div>

                    <div class="mb-4">
                        <label for="coupon-description" class="form-label">Mô tả (không bắt buộc)</label>
                        <textarea id="coupon-description" name="description" class="form-control" rows="2" maxlength="255"><?= $value('description') ?></textarea>
                    </div>

                    <button type="submit" class="btn btn-primary">Lưu mã giảm giá</button>
                    <a href="<?= ADMIN_URL ?>coupons" class="btn btn-outline-secondary ms-2">Quay về danh sách</a>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
(() => {
    const type = document.getElementById('coupon-type');
    const discount = document.getElementById('coupon-discount');
    const label = document.getElementById('coupon-discount-label');
    const cap = document.getElementById('coupon-cap');
    const sync = () => {
        const percent = type.value === 'percent';
        label.textContent = percent ? 'Phần trăm giảm (%)' : 'Số tiền giảm (đ)';
        discount.max = percent ? '100' : '<?= $maxMoney ?>';
        cap.disabled = !percent;
        document.getElementById('coupon-cap-field').hidden = !percent;
    };
    type.addEventListener('change', sync);
    sync();
})();
</script>
