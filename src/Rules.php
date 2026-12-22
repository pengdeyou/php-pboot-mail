<?php

declare(strict_types=1);

namespace PbootMail;

/**
 * **纯规则函数** ✓ —— 五语言必须逐字一致 ✓。
 */
final class Rules
{
    private function __construct()
    {
    }

    /** 判 **键是否敏感** ✓（I19 ✓）。 */
    public static function isSensitiveKey(string $key): bool
    {
        return in_array(strtolower(trim($key)), Constants::SENSITIVE_KEYS, true);
    }

    /**
     * 渲染 **键值对** ✓（I19 ✓ —— 按**名字典序** ✓）。
     *
     * @param array<string, string> $params 键值对 ✓
     */
    public static function renderParams(array $params): string
    {
        $sorted = $params;
        ksort($sorted, SORT_STRING);
        $parts = [];
        foreach ($sorted as $key => $value) {
            if (self::isSensitiveKey((string) $key)) {
                $value = '***';
            }
            $parts[] = $key . '=' . $value;
        }

        return implode(', ', $parts);
    }

    /** 判 **地址是否合法** ✓（I02 ✓）。 */
    public static function isValidAddress(string $address): bool
    {
        $trimmed = trim($address);
        if ($trimmed === '') {
            return false;
        }
        $parts = explode('@', $trimmed);
        if (count($parts) !== 2) {
            return false;
        }
        if ($parts[0] === '' || $parts[1] === '') {
            return false;
        }

        return str_contains($parts[1], '.');
    }

    /** 判 **是否含换行** ✓（I09 ✓）。 */
    public static function hasInjection(string $value): bool
    {
        return str_contains($value, "\r") || str_contains($value, "\n");
    }

    /** 截断 **主题** ✓（I04 ✓）。 */
    public static function truncateSubject(string $subject): string
    {
        if (mb_strlen($subject, 'UTF-8') <= Constants::MAX_SUBJECT_LENGTH) {
            return $subject;
        }

        return mb_substr($subject, 0, Constants::MAX_SUBJECT_LENGTH, 'UTF-8');
    }

    /**
     * 渲染 **模板** ✓（I10 ✓ —— 缺失占位符**原样保留** ✓）。
     *
     * @param array<string, string> $params 参数表 ✓
     */
    public static function renderTemplate(string $template, array $params): string
    {
        $out = $template;
        foreach ($params as $key => $value) {
            $out = str_replace('{' . $key . '}', $value, $out);
        }

        return $out;
    }

    /** 转义 **HTML** ✓（I11 ✓ —— **先转义 `&`** ✓）。 */
    public static function escapeHtml(string $raw): string
    {
        $out = str_replace('&', '&amp;', $raw);
        $out = str_replace('<', '&lt;', $out);
        $out = str_replace('>', '&gt;', $out);
        $out = str_replace('"', '&quot;', $out);
        $out = str_replace("'", '&#39;', $out);

        return $out;
    }

    /** 归一 **重试次数** ✓（I16 ✓）。 */
    public static function normalizeRetries(int $retries): int
    {
        if ($retries < 0) {
            return 0;
        }

        return min($retries, Constants::MAX_RETRIES);
    }

    /** 归一 **频率上限** ✓（I17 ✓）。 */
    public static function normalizeRate(int $rate): int
    {
        if ($rate < 0) {
            return 0;
        }

        return min($rate, Constants::MAX_RATE_PER_MINUTE);
    }

    /**
     * 归一 **地址列表** ✓（I01 ✓ —— 去空白 ✓ —— 忽略空项 ✓）。
     *
     * @param array<int, string> $items 地址列表 ✓
     * @return array<int, string> 归一后的列表 ✓
     */
    public static function normalizeAddresses(array $items): array
    {
        $out = [];
        foreach ($items as $item) {
            $trimmed = trim((string) $item);
            if ($trimmed !== '') {
                $out[] = $trimmed;
            }
        }

        return $out;
    }

    /** 把 **传输层错误**映射成统一码 ✓（I14 ✓）。 */
    public static function mapTransportError(string $message): string
    {
        $lower = strtolower($message);
        if (str_contains($lower, 'reject') || str_contains($lower, '550')) {
            return Code::SMTP_REJECTED;
        }

        return Code::SMTP_UNAVAILABLE;
    }
}
