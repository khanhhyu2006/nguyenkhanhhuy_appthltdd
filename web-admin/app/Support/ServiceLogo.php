<?php

namespace App\Support;

class ServiceLogo
{
    // Kiểm tra giá trị có trỏ đến logo lưu trong dự án hay không.
    public static function isLocal(string $value): bool
    {
        return preg_match('~^logos/[a-z0-9-]+\.(?:svg|png|webp|jpe?g)$~D', $value) === 1;
    }

    // Kiểm tra giá trị logo có được chấp nhận hay không.
    public static function accepts(mixed $value): bool
    {
        return is_string($value) && (self::isLocal($value)
            || (filter_var($value, FILTER_VALIDATE_URL) && in_array(parse_url($value, PHP_URL_SCHEME), ['http', 'https'], true)));
    }

    // Chuẩn hóa nguồn ảnh trước khi hiển thị.
    public static function source(?string $value): ?string
    {
        if (!self::accepts($value)) return null;

        return self::isLocal($value) ? asset($value) : $value;
    }
}
