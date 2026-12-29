<?php

declare(strict_types=1);

namespace UIAwesome\Html\Helper\Tests;

use PHPUnit\Framework\Attributes\{DataProviderExternal, Group};
use PHPUnit\Framework\TestCase;
use ReflectionClassConstant;
use Stringable;
use UIAwesome\Html\Helper\CSSClass;
use UIAwesome\Html\Helper\Tests\Provider\CSSClassProvider;
use UnitEnum;

use function array_unique;
use function bin2hex;
use function chr;
use function implode;
use function preg_match;
use function preg_split;
use function sprintf;

/**
 * Unit tests for the {@see CSSClass} helper.
 *
 * {@see CSSClassProvider} for test case data providers.
 */
#[Group('helper')]
final class CSSClassTest extends TestCase
{
    /**
     * @param mixed[] $attributes
     * @param list<array{classes: mixed[]|string|Stringable|UnitEnum|null, override?: bool}> $operations
     * @param mixed[] $expected
     */
    #[DataProviderExternal(CSSClassProvider::class, 'values')]
    public function testAddClassAttributeValue(
        array $attributes,
        array $operations,
        array $expected,
        string $message,
    ): void {
        foreach ($operations as $operation) {
            $override = $operation['override'] ?? null;

            match ($override) {
                true => CSSClass::add($attributes, $operation['classes'], true),
                default => CSSClass::add($attributes, $operation['classes']),
            };
        }

        self::assertSame(
            $expected,
            $attributes,
            $message,
        );
    }

    public function testAddClassifiesEveryByteLikeTheClassNamePattern(): void
    {
        $pattern = new ReflectionClassConstant(CSSClass::class, 'VALID_CSS_CLASS_PATTERN')->getValue();

        self::assertIsString(
            $pattern,
            'Class name pattern must be a string.',
        );

        for ($byte = 0; $byte <= 255; ++$byte) {
            $character = chr($byte);

            foreach (["a{$character}b", $character, "a {$character} b", "{$character}a b", "a b{$character}"] as $classes) {
                $tokens = preg_split('/\s+/', $classes, -1, PREG_SPLIT_NO_EMPTY);

                $expected = [];

                foreach ($tokens === false ? [] : $tokens as $token) {
                    if (preg_match($pattern, $token) === 1) {
                        $expected[] = $token;
                    }
                }

                $attributes = [];

                CSSClass::add($attributes, $classes);

                self::assertSame(
                    $expected === [] ? [] : ['class' => implode(' ', array_unique($expected))],
                    $attributes,
                    sprintf("Input '%s' must keep the tokens the class name pattern accepts.", bin2hex($classes)),
                );
            }
        }
    }
}
