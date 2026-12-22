<?php

declare(strict_types=1);

namespace PbootMail;

/**
 * **邮件** ✓（I01 ✓）。
 */
final class Mail
{
    /** @var string */
    public string $from = '';
    /** @var array<int, string> */
    public array $to = [];
    /** @var array<int, string> */
    public array $cc = [];
    /** @var array<int, string> */
    public array $bcc = [];
    /** @var string */
    public string $replyTo = '';
    /** @var string */
    public string $subject = '';
    /** @var string */
    public string $text = '';
    /** @var string */
    public string $html = '';
    /** @var array<int, array{filename: string, size: int}> */
    public array $attachments = [];
    /** @var string */
    public string $idempotentKey = '';
    /** @var int */
    public int $retries = 0;
    /** @var array<string, string> */
    public array $params = [];
}
