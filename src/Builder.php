<?php

declare(strict_types=1);

namespace PbootMail;

/**
 * **邮件构建** ✓（I01~I09/I12/I15 ✓）。
 */
final class Builder
{
    private function __construct()
    {
    }

    /**
     * 校验并**构建邮件** ✓。
     *
     * @return array{0: Mail|null, 1: string} 邮件与结果码 ✓
     */
    public static function build(Mail $mail): array
    {
        if (strlen($mail->idempotentKey) > Constants::MAX_IDEMPOTENT_KEY_LENGTH) {
            return [null, Code::INVALID_IDEMPOTENT_KEY];
        }
        if (Rules::hasInjection($mail->subject) || Rules::hasInjection($mail->from) || Rules::hasInjection($mail->replyTo)) {
            return [null, Code::HEADER_INJECTION];
        }
        foreach (array_merge($mail->to, $mail->cc, $mail->bcc) as $item) {
            if (Rules::hasInjection($item)) {
                return [null, Code::HEADER_INJECTION];
            }
        }
        $mail->from = trim($mail->from);
        $mail->subject = trim($mail->subject);
        $mail->replyTo = trim($mail->replyTo);
        $mail->to = Rules::normalizeAddresses($mail->to);
        $mail->cc = Rules::normalizeAddresses($mail->cc);
        $mail->bcc = Rules::normalizeAddresses($mail->bcc);
        if (!Rules::isValidAddress($mail->from)) {
            return [null, Code::INVALID_ADDRESS];
        }
        foreach ([$mail->to, $mail->cc, $mail->bcc] as $group) {
            if (count($group) > Constants::MAX_RECIPIENTS) {
                return [null, Code::TOO_MANY_RECIPIENTS];
            }
            foreach ($group as $item) {
                if (!Rules::isValidAddress($item)) {
                    return [null, Code::INVALID_ADDRESS];
                }
            }
        }
        if (count($mail->to) === 0 && count($mail->cc) === 0 && count($mail->bcc) === 0) {
            return [null, Code::INVALID_ADDRESS];
        }
        if ($mail->text === '' && $mail->html === '') {
            return [null, Code::INVALID_CONTENT];
        }
        if (strlen($mail->text) + strlen($mail->html) > Constants::MAX_BODY_BYTES) {
            return [null, Code::BODY_TOO_LARGE];
        }
        if (count($mail->attachments) > Constants::MAX_ATTACHMENTS) {
            return [null, Code::TOO_MANY_ATTACHMENTS];
        }
        foreach ($mail->attachments as $item) {
            if ((int) $item['size'] > Constants::MAX_ATTACHMENT_BYTES) {
                return [null, Code::ATTACHMENT_TOO_LARGE];
            }
        }
        $mail->subject = Rules::truncateSubject($mail->subject);
        $mail->retries = Rules::normalizeRetries($mail->retries);

        return [$mail, Code::OK];
    }

    /** 判 **内容类型** ✓（I08 ✓）。 */
    public static function contentType(Mail $mail): string
    {
        if ($mail->html !== '') {
            return Constants::CONTENT_HTML;
        }

        return Constants::CONTENT_TEXT;
    }

    /**
     * 合并 **收件人** ✓（I12 ✓ —— 顺序 to→cc→bcc ✓）。
     *
     * @return array<int, string> 合并后的地址列表 ✓
     */
    public static function mergedRecipients(Mail $mail): array
    {
        return array_merge($mail->to, $mail->cc, $mail->bcc);
    }
}
