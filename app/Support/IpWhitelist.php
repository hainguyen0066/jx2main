<?php

namespace App\Support;

/**
 * Kiểm tra IP nguồn có nằm trong danh sách cho phép hay không.
 *
 * Danh sách được nhập trong admin (Cài đặt → Thanh toán), mỗi dòng hoặc mỗi
 * mục phân tách bởi dấu phẩy là một luật, hỗ trợ 3 dạng:
 *   - IP chính xác:  113.160.92.202
 *   - CIDR:          113.160.92.0/24
 *   - Wildcard:      113.160.92.*
 * Dòng bắt đầu bằng # là ghi chú.
 *
 * Danh sách rỗng nghĩa là KHÔNG giới hạn — tránh việc cấu hình thiếu làm chết
 * luồng IPN đang chạy tốt.
 */
class IpWhitelist
{
    /**
     * @param string $ip IP cần kiểm tra
     * @param string $rules danh sách luật thô lấy từ setting
     */
    public static function matches(string $ip, string $rules): bool
    {
        $list = self::parse($rules);

        if ($list === []) {
            return true;
        }

        foreach ($list as $rule) {
            if (self::matchRule($ip, $rule)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Tách chuỗi cấu hình thành mảng luật hợp lệ.
     *
     * Bỏ dòng trống, dòng ghi chú (#), và cả những dòng không phải luật IP —
     * người dùng hay dán kèm tiêu đề phân nhóm kiểu "Môi trường production:".
     * Nếu giữ lại, chúng thành luật chết không bao giờ khớp; bỏ đi thì rõ ràng
     * hơn và tránh hiểu nhầm là danh sách đã có luật.
     *
     * @return string[]
     */
    public static function parse(string $rules): array
    {
        $parts = preg_split('/[\r\n,;]+/', $rules) ?: [];

        $parts = array_map('trim', $parts);
        $parts = array_filter($parts, fn ($p) => $p !== '' && ! str_starts_with($p, '#') && self::isValidRule($p));

        return array_values($parts);
    }

    /**
     * Luật hợp lệ: IP (v4/v6), CIDR v4, hoặc wildcard v4.
     */
    private static function isValidRule(string $rule): bool
    {
        if (str_contains($rule, '/')) {
            [$subnet, $bits] = array_pad(explode('/', $rule, 2), 2, null);

            return filter_var($subnet, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) !== false
                && is_numeric($bits) && (int) $bits >= 0 && (int) $bits <= 32;
        }

        if (str_contains($rule, '*')) {
            return (bool) preg_match('/^(\d{1,3}|\*)(\.(\d{1,3}|\*)){3}$/', $rule);
        }

        return filter_var($rule, FILTER_VALIDATE_IP) !== false;
    }

    private static function matchRule(string $ip, string $rule): bool
    {
        if (str_contains($rule, '/')) {
            return self::matchCidr($ip, $rule);
        }

        if (str_contains($rule, '*')) {
            $pattern = '/^' . str_replace('\*', '[^.]+', preg_quote($rule, '/')) . '$/';

            return (bool) preg_match($pattern, $ip);
        }

        return $ip === $rule;
    }

    /**
     * So khớp CIDR cho IPv4. IPv6 chỉ hỗ trợ dạng IP chính xác.
     */
    private static function matchCidr(string $ip, string $cidr): bool
    {
        [$subnet, $bits] = array_pad(explode('/', $cidr, 2), 2, null);

        $ipLong = ip2long($ip);
        $subnetLong = ip2long((string) $subnet);

        if ($ipLong === false || $subnetLong === false || ! is_numeric($bits)) {
            return false;
        }

        $bits = (int) $bits;

        if ($bits < 0 || $bits > 32) {
            return false;
        }

        if ($bits === 0) {
            return true;
        }

        $mask = -1 << (32 - $bits);

        return ($ipLong & $mask) === ($subnetLong & $mask);
    }
}
