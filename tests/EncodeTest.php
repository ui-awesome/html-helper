<?php

declare(strict_types=1);

namespace uiawesome\html\helper\tests;

use PHPUnit\Framework\Attributes\{DataProviderExternal, Group};
use PHPUnit\Framework\TestCase;
use Stringable;
use uiawesome\html\helper\Encode;
use uiawesome\html\helper\tests\provider\EncodeProvider;

/**
 * Unit tests for the {@see Encode} helper.
 *
 * {@see EncodeProvider} for test case data providers.
 */
#[Group('helper')]
final class EncodeTest extends TestCase
{
    #[DataProviderExternal(EncodeProvider::class, 'content')]
    public function testEncodeContentHandlesEntitiesAndDoubleEncoding(
        string|Stringable $value,
        string $expected,
        bool $doubleEncode,
    ): void {
        $encodeContent = match ($doubleEncode) {
            true => Encode::content($value),
            false => Encode::content($value, $doubleEncode),
        };

        $doubleEncodeValue = $doubleEncode ? 'true' : 'false';

        self::assertSame(
            $expected,
            $encodeContent,
            "Should encode content ({$value}) as ({$expected}) with doubleEncode='{$doubleEncodeValue}'.",
        );
    }

    #[DataProviderExternal(EncodeProvider::class, 'value')]
    public function testEncodeValueHandlesMixedTypesAndDoubleEncoding(
        float|int|string|Stringable|null $value,
        string $expected,
        bool $doubleEncode,
    ): void {
        $encodeValue = match ($doubleEncode) {
            true => Encode::value($value),
            false => Encode::value($value, $doubleEncode),
        };

        $doubleEncodeValue = $doubleEncode ? 'true' : 'false';

        self::assertSame(
            $expected,
            $encodeValue,
            "Should encode value ({$value}) as ({$expected}) with doubleEncode='{$doubleEncodeValue}'.",
        );
    }
}
