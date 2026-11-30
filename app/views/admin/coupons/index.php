<?php
$money = static fn($amount): string => number_format((int)$amount, 0, ',', '.') . ' đ';
$timezone = new DateTimeZone(date_default_timezone_get());
$statuses = [
    'active' => ['Đang áp dụng', 'bg-success'],
    'inactive' => ['Ngừng áp dụng', 'bg-secondary'],
    'scheduled' => ['Chưa có hiệu lực', 'bg-secondary'],
    'expired' => ['Hết hạn', 'bg-secondary'],
    'exhausted' => ['Hết lượt', 'bg-warning text-dark'],
];
$itemName = 'mã giảm giá';
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <h1 class="h4 mb-0">Mã giảm giá</h1>
    <a class="btn btn-primary" href="<?= ADMIN_URL ?>coupons/create">Tạo mã giảm giá</a>
</div>

<div class="card">
    <?php if (!$coupons): ?>
        <div class="card-body text-muted">Chưa có mã giảm giá. Chọn “Tạo mã giảm giá” để thêm mã đầu tiên.</div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th scope="col">Mã</th>
                        <th scope="col">Mức giảm</th>
                        <th scope="col">Đơn tối thiểu</th>
                        <th scope="col">Đã dùng / Giới hạn</th>
                        <th scope="col">Hết hạn</th>
                        <th scope="col">Trạng thái</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($coupons as $coupon): ?>
                        <?php
                        $percent = $coupon['discount_type'] === 'percent';
                        [$status, $badge] = $statuses[$coupon['status']];
                        $expiry = (new DateTimeImmutable($coupon['expires_at']))->setTimezone($timezone);
                        ?>
                        <tr>
                            <td>
                                <strong><?= htmlspecialchars($coupon['code']) ?></strong>
                                <?php if ($coupon['description'] !== null && $coupon['description'] !== ''): ?>
                                    <div class="small text-muted text-break"><?= htmlspecialchars($coupon['description']) ?></div>
                                <?php endif; ?>
                            </td>
                            <td class="text-nowrap">
                                <?= $percent ? (int)$coupon['discount_value'] . '%' : $money($coupon['discount_value']) ?>
                                <?php if ($percent && $coupon['max_discount'] !== null): ?>
                                    <div class="small text-muted">Tối đa <?= $money($coupon['max_discount']) ?></div>
                                <?php endif; ?>
                            </td>
                            <td class="text-nowrap"><?= $money($coupon['min_order_amount']) ?></td>
                            <td><?= (int)$coupon['used_count'] ?> / <?= $coupon['usage_limit'] === null ? 'Không giới hạn' : (int)$coupon['usage_limit'] ?></td>
                            <td class="text-nowrap"><time datetime="<?= $expiry->format(DateTimeInterface::ATOM) ?>"><?= $expiry->format('d/m/Y H:i') ?></time></td>
                            <td><span class="badge <?= $badge ?>"><?= $status ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php include ROOT . '/app/views/admin/partials/pagination.php'; ?>
    <?php endif; ?>
</div>
