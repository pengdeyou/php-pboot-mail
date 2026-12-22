<?php

declare(strict_types=1);

namespace PbootMail;

/**
 * **各类上限与常量** ✓（I03~I08/I15~I17/I19 ✓）。
 */
final class Constants
{
    /** 单字段收件人上限 ✓。 */
    public const MAX_RECIPIENTS = 100;
    /** 主题长度上限 ✓。 */
    public const MAX_SUBJECT_LENGTH = 255;
    /** 正文上限 ✓。 */
    public const MAX_BODY_BYTES = 1048576;
    /** 附件数上限 ✓。 */
    public const MAX_ATTACHMENTS = 10;
    /** 单附件大小上限 ✓。 */
    public const MAX_ATTACHMENT_BYTES = 10485760;
    /** 幂等键长度上限 ✓。 */
    public const MAX_IDEMPOTENT_KEY_LENGTH = 128;
    /** 重试次数上限 ✓。 */
    public const MAX_RETRIES = 5;
    /** 每分钟发送上限 ✓。 */
    public const MAX_RATE_PER_MINUTE = 10000;
    /** 默认重试次数 ✓。 */
    public const DEFAULT_RETRIES = 0;

    /** 发送成功 ✓。 */
    public const STATUS_SUCCESS = 'SUCCESS';
    /** 发送失败 ✓。 */
    public const STATUS_FAILED = 'FAILED';
    /** 幂等跳过 ✓。 */
    public const STATUS_SKIPPED = 'SKIPPED';
    /** 纯文本 ✓。 */
    public const CONTENT_TEXT = 'TEXT';
    /** HTML ✓。 */
    public const CONTENT_HTML = 'HTML';

    /** 敏感键集合 ✓（I19 ✓）。 */
    public const SENSITIVE_KEYS = ['password', 'secret', 'token', 'apikey', 'api_key'];

    private function __construct()
    {
    }
}
