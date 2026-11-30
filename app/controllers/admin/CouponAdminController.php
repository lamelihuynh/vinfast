<?php

final class CouponAdminController
{
    private const MAX_MONEY = 999999999999999;
    private const MAX_USAGE = 2147483647;

    public function index(): void
    {
        $page = filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT) ?: 1;
        $pg = new Pagination(Coupon::count(), $page, 10);
        SEO::set('Mã giảm giá');
        View::render('admin/coupons/index', [
            'coupons' => Coupon::page($pg->limit(), $pg->offset()),
            'pg' => $pg,
            'pageUrl' => ADMIN_URL . 'coupons?page=',
        ], 'admin');
    }

    public function create(): void
    {
        $form = $_SESSION['coupon_form'] ?? self::defaults();
        unset($_SESSION['coupon_form']);
        SEO::set('Tạo mã giảm giá');
        View::render('admin/coupons/form', [
            'form' => $form,
            'maxMoney' => self::MAX_MONEY,
            'maxUsage' => self::MAX_USAGE,
        ], 'admin');
    }

    public function save(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
            header('Allow: POST');
            http_response_code(405);
            return;
        }
        Auth::verifyCsrf();

        $form = [];
        foreach (array_keys(self::defaults()) as $key) {
            $value = $_POST[$key] ?? '';
            $form[$key] = is_string($value) ? trim($value) : '';
        }

        [$coupon, $errors] = self::validate($form);
        if (!$errors) {
            try {
                if (Coupon::create($coupon)) {
                    unset($_SESSION['coupon_form']);
                    $_SESSION['flash'] = 'Đã tạo mã giảm giá ' . $coupon['code'] . '.';
                    header('Location: ' . ADMIN_URL . 'coupons', true, 303);
                    return;
                }
                $errors[] = 'Mã giảm giá đã tồn tại. Hãy chọn mã khác.';
            } catch (PDOException $e) {
                error_log('Coupon creation failed: ' . $e->getCode());
                $errors[] = 'Không thể tạo mã giảm giá lúc này. Vui lòng thử lại.';
            }
        }

        $_SESSION['coupon_form'] = $form;
        $_SESSION['errors'] = $errors;
        header('Location: ' . ADMIN_URL . 'coupons/create', true, 303);
    }

    private static function defaults(): array
    {
        return [
            'code' => '',
            'description' => '',
            'discount_type' => 'fixed',
            'discount_value' => '',
            'max_discount' => '',
            'min_order_amount' => '0',
            'usage_limit' => '',
            'expires_at' => (new DateTimeImmutable('+30 days'))->format('Y-m-d\TH:i'),
        ];
    }

    private static function validate(array $form): array
    {
        $errors = [];
        $code = strtoupper($form['code']);
        if (!preg_match('/\A[A-Z0-9_-]{1,40}\z/', $code)) {
            $errors[] = 'Mã giảm giá phải có từ 1 đến 40 ký tự, chỉ gồm chữ cái, số, dấu gạch ngang hoặc gạch dưới.';
        }
        if (!preg_match('/\A[^\x00]{0,255}\z/u', $form['description'])) {
            $errors[] = 'Mô tả không được vượt quá 255 ký tự.';
        }

        $type = $form['discount_type'];
        $percent = $type === 'percent';
        if (!$percent && $type !== 'fixed') {
            $errors[] = 'Hãy chọn loại giảm giá hợp lệ.';
        }
        $value = self::integer($form['discount_value'], 1, $percent ? 100 : self::MAX_MONEY);
        if ($value === null) {
            $errors[] = $percent ? 'Phần trăm giảm phải là số nguyên từ 1 đến 100.' : 'Số tiền giảm phải là số nguyên dương hợp lệ.';
        }

        $cap = null;
        if ($percent && $form['max_discount'] !== '') {
            $cap = self::integer($form['max_discount'], 1, self::MAX_MONEY);
            if ($cap === null) {
                $errors[] = 'Mức giảm tối đa phải là số nguyên dương hợp lệ.';
            }
        }
        $minimum = self::integer($form['min_order_amount'] === '' ? '0' : $form['min_order_amount'], 0, self::MAX_MONEY);
        if ($minimum === null) {
            $errors[] = 'Giá trị đơn tối thiểu phải là số nguyên không âm hợp lệ.';
        }
        $quota = null;
        if ($form['usage_limit'] !== '') {
            $quota = self::integer($form['usage_limit'], 1, self::MAX_USAGE);
            if ($quota === null) {
                $errors[] = 'Giới hạn lượt dùng phải là số nguyên dương hợp lệ.';
            }
        }

        $rawExpiry = $form['expires_at'];
        $expiry = preg_match('/\A[0-9]{4}-[0-9]{2}-[0-9]{2}T[0-9]{2}:[0-9]{2}\z/', $rawExpiry)
            ? DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $rawExpiry)
            : false;
        if (!$expiry || $expiry->format('Y-m-d\TH:i') !== $rawExpiry || $expiry <= new DateTimeImmutable()) {
            $errors[] = 'Thời điểm hết hạn phải hợp lệ và nằm trong tương lai.';
        }

        return [[
            'code' => $code,
            'description' => $form['description'] !== '' ? $form['description'] : null,
            'discount_type' => $type,
            'discount_value' => $value,
            'max_discount' => $cap,
            'min_order_amount' => $minimum,
            'usage_limit' => $quota,
            'expires_at' => $expiry ? $expiry->format(DateTimeInterface::ATOM) : null,
        ], $errors];
    }

    private static function integer(string $raw, int $min, int $max): ?int
    {
        $value = (int)$raw;
        return ctype_digit($raw) && $value >= $min && $value <= $max ? $value : null;
    }
}
