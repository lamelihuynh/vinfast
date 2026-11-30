<?php

final class Coupon
{
    public static function count(): int
    {
        return (int)Db::pg()->query('SELECT count(*) FROM coupons')->fetchColumn();
    }

    public static function page(int $limit, int $offset): array
    {
        $stmt = Db::pg()->prepare("SELECT code, description, discount_type, discount_value, max_discount,
                min_order_amount, usage_limit, used_count, expires_at,
                CASE
                    WHEN NOT is_active THEN 'inactive'
                    WHEN now() < starts_at THEN 'scheduled'
                    WHEN now() > expires_at THEN 'expired'
                    WHEN used_count >= usage_limit THEN 'exhausted'
                    ELSE 'active'
                END AS status
            FROM coupons ORDER BY id DESC LIMIT ? OFFSET ?");
        $stmt->bindValue(1, $limit, PDO::PARAM_INT);
        $stmt->bindValue(2, $offset, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public static function create(array $coupon): bool
    {
        $stmt = Db::pg()->prepare('INSERT INTO coupons
            (code, description, discount_type, discount_value, max_discount, min_order_amount, usage_limit, expires_at)
            VALUES (:code, :description, :discount_type, :discount_value, :max_discount, :min_order_amount, :usage_limit, :expires_at)
            ON CONFLICT (upper(code)) DO NOTHING RETURNING id');
        $stmt->execute($coupon);
        return $stmt->fetchColumn() !== false;
    }
}
