<?php

declare(strict_types=1);

namespace PbootMail;

/**
 * **发送结果** ✓（I13/I15 ✓）。
 */
final class Result
{
    /** @var string */
    public string $status = '';
    /** @var string */
    public string $code = '';
    /** @var string */
    public string $message = '';
}
