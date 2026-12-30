<?php

declare(strict_types=1);

namespace uiawesome\html\helper\tests;

use InvalidArgumentException;
use PHPUnit\Framework\Attributes\{DataProviderExternal, Group};
use PHPUnit\Framework\TestCase;
use uiawesome\html\helper\exception\Message;
use uiawesome\html\helper\Naming;
use uiawesome\html\helper\tests\provider\NamingProvider;

use function array_unique;
use function preg_quote;

/**
 * Unit tests for the {@see Naming} helper.
 *
 * {@see NamingProvider} for test case data providers.
 */
#[Group('helper')]
final class NamingTest extends TestCase
{
    #[DataProviderExternal(NamingProvider::class, 'arrayableName')]
    public function testGenerateArrayableName(string $attribute, string $expected): void
    {
        self::assertSame(
            $expected,
            Naming::generateArrayableName($attribute),
            'Should generate arrayable name for the provided attribute as expected.',
        );
    }

    public function testGenerateIdAppendsHexCharactersToTheDefaultPrefix(): void
    {
        self::assertMatchesRegularExpression(
            '/^id-[0-9a-f]{16}$/D',
            Naming::generateId(),
            "Format: 'id-' followed by 16 hexadecimal characters.",
        );
    }

    public function testGenerateIdReturnsDistinctIdentifiers(): void
    {
        $ids = [];

        for ($i = 0; $i < 10000; ++$i) {
            $ids[] = Naming::generateId();
        }

        self::assertCount(
            10000,
            array_unique($ids),
            'Every identifier must be distinct.',
        );
    }

    #[DataProviderExternal(NamingProvider::class, 'idPrefix')]
    public function testGenerateIdUsesThePrefixAsGiven(string $prefix): void
    {
        self::assertMatchesRegularExpression(
            '/^' . preg_quote($prefix, '/') . '[0-9a-f]{16}$/D',
            Naming::generateId($prefix),
            'Prefix must precede 16 hexadecimal characters.',
        );
    }

    public function testGenerateInputId(): void
    {
        self::assertSame(
            'namingtest-string',
            Naming::generateInputId('NamingTest', 'string'),
            'Should generate input ID by combining form name and attribute with hyphen.',
        );
    }

    public function testGenerateInputIdWithMultibyteCharacters(): void
    {
        self::assertSame(
            'testform-mąka',
            Naming::generateInputId('TestForm', 'mĄkA'),
            'Should generate input ID with multibyte characters correctly normalized to lowercase.',
        );
    }

    #[DataProviderExternal(NamingProvider::class, 'inputName')]
    public function testGenerateInputName(string $formName, string $attribute, bool $arrayable, string $expected): void
    {
        $name = match ($arrayable) {
            true => Naming::generateInputName($formName, $attribute, true),
            false => Naming::generateInputName($formName, $attribute),
        };

        self::assertSame(
            $expected,
            $name,
            'Should generate input name for given form and attribute according to arrayable flag.',
        );
    }

    public function testThrowInvalidArgumentExceptionForEmptyFormModelWithTabularInput(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage(
            Message::FORM_MODEL_NAME_CANNOT_BE_EMPTY->getMessage(),
        );

        Naming::generateInputName('', '[0]dates[0]');
    }

    #[DataProviderExternal(NamingProvider::class, 'invalidProperty')]
    public function testThrowInvalidArgumentExceptionForInvalidPropertyName(string $property): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage(
            Message::CANNOT_PARSE_PROPERTY->getMessage($property),
        );

        Naming::generateInputName('TestForm', $property);
    }
}
