<?php

declare(strict_types=1);

namespace WaffleTests\Commons\Utils\Http;

use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\TestCase;
use Waffle\Commons\Utils\Http\RequestBodyError;

/** The attribute and its values are public (contracts/BC-POLICY.md §7): an application may compare the strings. */
#[CoversNothing]
final class RequestBodyErrorTest extends TestCase
{
    public function testTheAttributeAndItsValuesKeepTheirPublicNames(): void
    {
        static::assertSame('waffle.body_error', RequestBodyError::ATTRIBUTE);
        static::assertSame('malformed_json', RequestBodyError::MALFORMED_JSON);
        static::assertSame('too_large', RequestBodyError::TOO_LARGE);
    }
}
