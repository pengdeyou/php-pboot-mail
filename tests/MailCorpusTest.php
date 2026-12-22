<?php

declare(strict_types=1);

namespace PbootMail\Tests;

use PHPUnit\Framework\TestCase;
use PbootMail\Code;
use PbootMail\Constants;
use PbootMail\Mail;
use PbootMail\Rules;
use PbootMail\Sender;

/**
 * **MAIL 语料对照** ✓（I01~I20 ✓）。
 */
final class MailCorpusTest extends TestCase
{
    /** 读语料 ✓。 */
    private function corpus(): array
    {
        $raw = file_get_contents(__DIR__ . '/../testdata/mail_corpus.json');
        self::assertIsString($raw, '读不到语料');
        $data = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
        self::assertIsArray($data);

        return $data;
    }

    /** 取段落 ✓。 */
    private function items(string $section): array
    {
        return $this->corpus()[$section] ?? [];
    }

    /** 按语料造**邮件** ✓。 */
    private function buildMail(array $item): Mail
    {
        $mail = new Mail();
        $mail->from = (string) ($item['from'] ?? '');
        $mail->to = $item['to'] ?? [];
        $mail->cc = $item['cc'] ?? [];
        $mail->bcc = $item['bcc'] ?? [];
        $mail->subject = (string) ($item['subject'] ?? '');
        $mail->text = (string) ($item['text'] ?? '');
        $mail->html = (string) ($item['html'] ?? '');
        $mail->idempotentKey = (string) ($item['idempotent_key'] ?? '');
        if (isset($item['subject_count'])) {
            $mail->subject = str_repeat((string) $item['subject_repeat'], (int) $item['subject_count']);
        }
        if (isset($item['text_count'])) {
            $mail->text = str_repeat((string) $item['text_repeat'], (int) $item['text_count']);
        }
        $count = (int) ($item['attachment_count'] ?? 0);
        for ($index = 0; $index < $count; $index++) {
            $mail->attachments[] = [
                'filename' => 'a.txt',
                'size' => (int) ($item['attachment_size'] ?? 0),
            ];
        }

        return $mail;
    }

    /** 造一封**合法邮件** ✓。 */
    private function validMail(array $item): Mail
    {
        $mail = new Mail();
        $mail->from = 'a@example.com';
        $mail->to = ['b@example.com'];
        $mail->subject = 's';
        $mail->text = 't';
        $mail->idempotentKey = (string) ($item['idempotent_key'] ?? '');

        return $mail;
    }

    /** 核对**地址校验** ✓（I02 ✓）。 */
    public function testAddress(): void
    {
        foreach ($this->items('address_cases') as $item) {
            self::assertSame(
                (bool) $item['expect_valid'],
                Rules::isValidAddress((string) $item['address']),
                $item['id'] . ' 地址'
            );
        }
    }

    /** 核对**邮件构建** ✓（I01/I03~I09/I12/I15 ✓）。 */
    public function testBuild(): void
    {
        foreach ($this->items('build_cases') as $item) {
            $id = (string) $item['id'];
            [$mail, $code] = \PbootMail\Builder::build($this->buildMail($item));
            self::assertSame((string) $item['expect_code'], $code, $id . ' 码');
            if ($code !== Code::OK) {
                continue;
            }
            self::assertNotNull($mail, $id . ' 邮件');
            if (isset($item['expect_content_type'])) {
                self::assertSame((string) $item['expect_content_type'], \PbootMail\Builder::contentType($mail), $id . ' 内容类型');
            }
            if (isset($item['expect_merged'])) {
                $expected = $item['expect_merged'];
                $got = \PbootMail\Builder::mergedRecipients($mail);
                self::assertSame($expected, $got, $id . ' 收件人');
            }
            if (isset($item['expect_subject_length'])) {
                self::assertSame((int) $item['expect_subject_length'], mb_strlen($mail->subject, 'UTF-8'), $id . ' 主题长度');
            }
        }
    }

    /** 核对**模板与转义** ✓（I10/I11 ✓）。 */
    public function testTemplate(): void
    {
        foreach ($this->items('template_cases') as $item) {
            $id = (string) $item['id'];
            if (isset($item['template'])) {
                $params = [];
                foreach ($item['params'] ?? [] as $key => $value) {
                    $params[(string) $key] = (string) $value;
                }
                self::assertSame((string) $item['expect'], Rules::renderTemplate((string) $item['template'], $params), $id . ' 渲染');
                continue;
            }
            self::assertSame((string) $item['expect'], Rules::escapeHtml((string) $item['raw']), $id . ' 转义');
        }
    }

    /** 核对**发送结果与错误映射** ✓（I13~I15/I17/I18 ✓）。 */
    public function testResult(): void
    {
        foreach ($this->items('result_cases') as $item) {
            $id = (string) $item['id'];
            $sender = new Sender(0);
            switch ((string) $item['action']) {
                case 'build':
                    [, $code] = \PbootMail\Builder::build($this->buildMail($item));
                    self::assertSame((string) $item['expect_code'], $code, $id . ' 码');
                    break;
                case 'success':
                    $result = $sender->send($this->validMail($item), static function (): string {
                        return '';
                    });
                    self::assertSame((string) $item['expect_status'], $result->status, $id . ' 状态');
                    break;
                case 'failed':
                    $result = $sender->send($this->validMail($item), static function (): string {
                        return 'boom';
                    });
                    self::assertSame((string) $item['expect_status'], $result->status, $id . ' 状态');
                    break;
                case 'duplicated':
                    $mail = $this->validMail($item);
                    $sender->send($mail, static function (): string {
                        return '';
                    });
                    $result = $sender->send($mail, static function (): string {
                        return '';
                    });
                    self::assertSame((string) $item['expect_status'], $result->status, $id . ' 状态');
                    self::assertSame((string) $item['expect_code'], $result->code, $id . ' 码');
                    break;
                case 'smtp_rejected':
                    $result = $sender->send($this->validMail($item), static function (): string {
                        return '550 rejected';
                    });
                    self::assertSame((string) $item['expect_code'], $result->code, $id . ' 码');
                    break;
                case 'smtp_unavailable':
                    $result = $sender->send($this->validMail($item), static function (): string {
                        return 'connection refused';
                    });
                    self::assertSame((string) $item['expect_code'], $result->code, $id . ' 码');
                    break;
                case 'rate_limited':
                    $limited = new Sender(1);
                    $limited->send($this->validMail($item), static function (): string {
                        return '';
                    });
                    $result = $limited->send($this->validMail($item), static function (): string {
                        return '';
                    });
                    self::assertSame((string) $item['expect_code'], $result->code, $id . ' 码');
                    break;
                case 'batch_partial':
                    $good = $this->validMail($item);
                    $bad = $this->validMail($item);
                    $results = $sender->batchSend([$good, $bad], static function (Mail $mail) use ($good): string {
                        return $mail === $good ? '' : 'boom';
                    });
                    self::assertSame((string) $item['expect_status'], Sender::batchStatus($results), $id . ' 汇总状态');
                    $success = 0;
                    $failed = 0;
                    foreach ($results as $result) {
                        if ($result->status === Constants::STATUS_SUCCESS) {
                            $success++;
                        }
                        if ($result->status === Constants::STATUS_FAILED) {
                            $failed++;
                        }
                    }
                    self::assertSame((int) $item['expect_success_count'], $success, $id . ' 成功数');
                    self::assertSame((int) $item['expect_failed_count'], $failed, $id . ' 失败数');
                    break;
                case 'batch_all':
                    $good = $this->validMail($item);
                    $results = $sender->batchSend([$good, $good], static function (): string {
                        return '';
                    });
                    self::assertSame((string) $item['expect_status'], Sender::batchStatus($results), $id . ' 汇总状态');
                    break;
            }
        }
    }

    /** 核对**敏感信息脱敏** ✓（I19 ✓）。 */
    public function testRender(): void
    {
        foreach ($this->items('render_cases') as $item) {
            $params = [];
            foreach ($item['params'] ?? [] as $key => $value) {
                $params[(string) $key] = (string) $value;
            }
            self::assertSame((string) $item['expect_render'], Rules::renderParams($params), $item['id'] . ' 渲染');
        }
    }

    /** 核对**重试次数** ✓（I16 ✓）。 */
    public function testRetry(): void
    {
        foreach ($this->items('retry_cases') as $item) {
            self::assertSame((int) $item['expect_retries'], Rules::normalizeRetries((int) $item['retries']), $item['id'] . ' 重试');
        }
    }

    /** 核对**默认值与常量** ✓（I03~I07/I15~I17/I19/I20 ✓）。 */
    public function testDefaults(): void
    {
        $node = $this->corpus()['defaults_case'];
        self::assertSame((int) $node['max_recipients'], Constants::MAX_RECIPIENTS, '收件人上限');
        self::assertSame((int) $node['max_subject_length'], Constants::MAX_SUBJECT_LENGTH, '主题上限');
        self::assertSame((int) $node['max_body_bytes'], Constants::MAX_BODY_BYTES, '正文上限');
        self::assertSame((int) $node['max_attachments'], Constants::MAX_ATTACHMENTS, '附件数上限');
        self::assertSame((int) $node['max_attachment_bytes'], Constants::MAX_ATTACHMENT_BYTES, '附件大小上限');
        self::assertSame((int) $node['max_idempotent_key_length'], Constants::MAX_IDEMPOTENT_KEY_LENGTH, '幂等键上限');
        self::assertSame((int) $node['max_retries'], Constants::MAX_RETRIES, '重试上限');
        self::assertSame((int) $node['max_rate_per_minute'], Constants::MAX_RATE_PER_MINUTE, '频率上限');
        self::assertSame((int) $node['default_retries'], Constants::DEFAULT_RETRIES, '默认重试数');
        foreach ($node['sensitive_keys'] as $key) {
            self::assertTrue(Rules::isSensitiveKey((string) $key), '应判为敏感');
        }
        $codes = [
            Code::INVALID_ADDRESS,
            Code::INVALID_CONTENT,
            Code::HEADER_INJECTION,
            Code::TOO_MANY_RECIPIENTS,
            Code::TOO_MANY_ATTACHMENTS,
            Code::ATTACHMENT_TOO_LARGE,
            Code::BODY_TOO_LARGE,
            Code::SMTP_REJECTED,
            Code::SMTP_UNAVAILABLE,
            Code::DUPLICATED,
            Code::INTERNAL,
            Code::INVALID_IDEMPOTENT_KEY,
            Code::RATE_LIMITED,
        ];
        foreach ($node['expect_codes'] as $code) {
            self::assertContains((string) $code, $codes, '缺错误码');
        }
        $statuses = [Constants::STATUS_SUCCESS, Constants::STATUS_FAILED, Constants::STATUS_SKIPPED];
        foreach ($node['expect_statuses'] as $status) {
            self::assertContains((string) $status, $statuses, '缺状态');
        }
        $contentTypes = [Constants::CONTENT_TEXT, Constants::CONTENT_HTML];
        foreach ($node['expect_content_types'] as $type) {
            self::assertContains((string) $type, $contentTypes, '缺内容类型');
        }
    }
}
