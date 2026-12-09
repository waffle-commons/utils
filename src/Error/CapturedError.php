<?php

declare(strict_types=1);

namespace Waffle\Commons\Utils\Error;

/**
 * The last PHP warning or notice that {@see ErrorCapture::run()} kept quiet.
 */
final readonly class CapturedError
{
    /**
     * @param int    $severity The `E_*` level PHP raised it with.
     * @param string $message  The message PHP raised.
     */
    public function __construct(
        public int $severity,
        public string $message,
    ) {}
}
