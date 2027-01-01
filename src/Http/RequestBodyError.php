<?php

declare(strict_types=1);

namespace Waffle\Commons\Utils\Http;

/**
 * How a request says that its body was not decoded: the attribute {@see self::ATTRIBUTE}, set to one of the values
 * below. The request factory (http's `GlobalsFactory`) sets it, because it runs before the pipeline and cannot answer
 * the client itself: the code that needs the body does, once the request is routed and authenticated. The parsed
 * body is then `null`, and the raw body is still there to read.
 *
 * Without the attribute, a `null` parsed body keeps its PSR-7 meaning: there is no body to parse.
 */
final readonly class RequestBodyError
{
    /** The request attribute. */
    public const string ATTRIBUTE = 'waffle.body_error';

    /** The body is not valid JSON, or nests deeper than the factory decodes: a 400. */
    public const string MALFORMED_JSON = 'malformed_json';

    /** The JSON body is longer than the factory decodes: a 413. */
    public const string TOO_LARGE = 'too_large';
}
