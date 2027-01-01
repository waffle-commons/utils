<?php

declare(strict_types=1);

namespace Waffle\Commons\Utils\Service;

use PhpToken;

/**
 * Resolves the fully-qualified class/interface/trait/enum name from a PHP file
 * using the native PHP tokenizer ({@see PhpToken::tokenize()}).
 *
 * Extracted from {@see \Waffle\Commons\Utils\Trait\ReflectionTrait} as part of
 * the Beta-1 Strategy refactor (audit: "Eradicate ReflectionTrait", Roadmap §1.2).
 * Token-based parsing avoids the ReDoS surface of regex-based scanners and
 * correctly handles PHP 8.x features (readonly classes, enums, bracketed
 * namespaces).
 *
 * A declaration is a `class`/`interface`/`trait`/`enum` keyword whose next
 * significant token is its name: a `::class` constant fetch (an attribute
 * argument such as `#[Listener(event: Event::class, priority: 5)]` included)
 * and an anonymous `new class` are never taken for one.
 */
final readonly class ClassParser
{
    private const array DECLARATION_TOKENS = [T_CLASS, T_INTERFACE, T_TRAIT, T_ENUM];

    /**
     * @return string FQCN, or `''` when no class/interface/trait/enum is found.
     */
    public function className(string $path): string
    {
        if (!file_exists($path) || !is_readable($path)) {
            return '';
        }

        $contents = file_get_contents($path);
        if ($contents === false) {
            return '';
        }

        $tokens = PhpToken::tokenize($contents);
        $namespace = '';

        foreach ($tokens as $i => $token) {
            if ($token->is(T_NAMESPACE)) {
                $namespace = self::namespaceAfter($tokens, $i);
                continue;
            }

            $class = self::declaredNameAt($tokens, $i, $token);
            if ($class !== '') {
                return $namespace !== '' ? $namespace . '\\' . $class : $class;
            }
        }

        return '';
    }

    /**
     * The name declared by `$candidate` (at `$index`), or `''` when that token
     * does not open a named class-like declaration.
     *
     * @param list<PhpToken> $tokens
     */
    private static function declaredNameAt(array $tokens, int $index, PhpToken $candidate): string
    {
        if (!$candidate->is(self::DECLARATION_TOKENS)) {
            return '';
        }

        $previous = self::significantNeighbour($tokens, $index, -1);
        if ($previous !== null && $previous->is([T_DOUBLE_COLON, T_NEW])) {
            return '';
        }

        $next = self::significantNeighbour($tokens, $index, 1);

        return $next !== null && $next->is(T_STRING) ? $next->text : '';
    }

    /**
     * The namespace name that follows the `namespace` keyword at `$index`,
     * up to its `;` or `{` (`''` for the global bracketed namespace).
     *
     * @param list<PhpToken> $tokens
     */
    private static function namespaceAfter(array $tokens, int $index): string
    {
        $namespace = '';

        for ($i = $index + 1; ($token = $tokens[$i] ?? null) !== null; $i++) {
            if ($token->is([';', '{'])) {
                break;
            }
            if (!$token->isIgnorable()) {
                $namespace .= $token->text;
            }
        }

        return $namespace;
    }

    /**
     * The nearest token before (`$step` = -1) or after (`$step` = 1) `$index`
     * that is not whitespace or a comment.
     *
     * @param list<PhpToken> $tokens
     */
    private static function significantNeighbour(array $tokens, int $index, int $step): ?PhpToken
    {
        for ($i = $index + $step; ($token = $tokens[$i] ?? null) !== null; $i += $step) {
            if (!$token->isIgnorable()) {
                return $token;
            }
        }

        return null;
    }
}
