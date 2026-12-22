<?php

declare(strict_types=1);

namespace PbootMail;

/**
 * **发送器** ✓（I13/I15/I17/I18 ✓ —— 核心只管状态判定 ✓）。
 */
final class Sender
{
    /** @var array<string, bool> */
    private array $seen = [];
    /** @var int */
    private int $sentCount = 0;
    /** @var int */
    private int $rateLimit;

    /** 造发送器 ✓。 */
    public function __construct(int $rateLimit = 0)
    {
        $this->rateLimit = Rules::normalizeRate($rateLimit);
    }

    /**
     * 发送 **一封**邮件 ✓（I13/I15/I17 ✓）。
     *
     * @param callable|null $transport 传输回调 ✓ —— 返回非空消息即视为失败 ✓
     */
    public function send(Mail $mail, ?callable $transport = null): Result
    {
        if ($mail->idempotentKey !== '') {
            if (isset($this->seen[$mail->idempotentKey])) {
                $result = new Result();
                $result->status = Constants::STATUS_SKIPPED;
                $result->code = Code::DUPLICATED;
                $result->message = '幂等命中';

                return $result;
            }
            $this->seen[$mail->idempotentKey] = true;
        }
        if ($this->rateLimit > 0 && $this->sentCount >= $this->rateLimit) {
            $result = new Result();
            $result->status = Constants::STATUS_FAILED;
            $result->code = Code::RATE_LIMITED;
            $result->message = '超出频率限制';

            return $result;
        }
        $this->sentCount++;
        if ($transport !== null) {
            $error = (string) $transport($mail);
            if ($error !== '') {
                $result = new Result();
                $result->status = Constants::STATUS_FAILED;
                $result->code = Rules::mapTransportError($error);
                $result->message = $error;

                return $result;
            }
        }
        $result = new Result();
        $result->status = Constants::STATUS_SUCCESS;
        $result->code = Code::OK;

        return $result;
    }

    /**
     * 批量 **发送** ✓（I18 ✓）。
     *
     * @param array<int, Mail> $mails 邮件列表 ✓
     * @return array<int, Result> 每封结果 ✓
     */
    public function batchSend(array $mails, ?callable $transport = null): array
    {
        $out = [];
        foreach ($mails as $mail) {
            $out[] = $this->send($mail, $transport);
        }

        return $out;
    }

    /**
     * 汇总 **批量状态** ✓（I18 ✓ —— 有失败则 `FAILED` ✓）。
     *
     * @param array<int, Result> $results 每封结果 ✓
     */
    public static function batchStatus(array $results): string
    {
        foreach ($results as $result) {
            if ($result->status === Constants::STATUS_FAILED) {
                return Constants::STATUS_FAILED;
            }
        }
        if (count($results) === 0) {
            return Constants::STATUS_SUCCESS;
        }
        foreach ($results as $result) {
            if ($result->status === Constants::STATUS_SKIPPED) {
                return Constants::STATUS_SKIPPED;
            }
        }

        return Constants::STATUS_SUCCESS;
    }
}
