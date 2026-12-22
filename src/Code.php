<?php

declare(strict_types=1);

namespace PbootMail;

/**
 * **统一结果码** ✓（I14/I20 ✓ —— 字符串值跨语言完全一致 ✓）。
 */
final class Code
{
    /** 成功 ✓。 */
    public const OK = 'OK';
    /** 地址非法 ✓。 */
    public const INVALID_ADDRESS = 'INVALID_ADDRESS';
    /** 正文缺失 ✓。 */
    public const INVALID_CONTENT = 'INVALID_CONTENT';
    /** 头注入 ✓。 */
    public const HEADER_INJECTION = 'HEADER_INJECTION';
    /** 收件人过多 ✓。 */
    public const TOO_MANY_RECIPIENTS = 'TOO_MANY_RECIPIENTS';
    /** 附件过多 ✓。 */
    public const TOO_MANY_ATTACHMENTS = 'TOO_MANY_ATTACHMENTS';
    /** 附件过大 ✓。 */
    public const ATTACHMENT_TOO_LARGE = 'ATTACHMENT_TOO_LARGE';
    /** 正文过大 ✓。 */
    public const BODY_TOO_LARGE = 'BODY_TOO_LARGE';
    /** SMTP 拒绝 ✓。 */
    public const SMTP_REJECTED = 'SMTP_REJECTED';
    /** SMTP 不可用 ✓。 */
    public const SMTP_UNAVAILABLE = 'SMTP_UNAVAILABLE';
    /** 幂等命中 ✓。 */
    public const DUPLICATED = 'DUPLICATED';
    /** 幂等键非法 ✓。 */
    public const INVALID_IDEMPOTENT_KEY = 'INVALID_IDEMPOTENT_KEY';
    /** 触发频率限制 ✓。 */
    public const RATE_LIMITED = 'RATE_LIMITED';
    /** 内部错误 ✓。 */
    public const INTERNAL = 'INTERNAL';

    private function __construct()
    {
    }
}
