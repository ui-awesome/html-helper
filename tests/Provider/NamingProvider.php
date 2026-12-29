<?php

declare(strict_types=1);

namespace UIAwesome\Html\Helper\Tests\Provider;

/**
 * Data provider for {@see \UIAwesome\Html\Helper\Tests\NamingTest} test cases.
 */
final class NamingProvider
{
    /**
     * @return array<string, array{string, string}>
     */
    public static function arrayableName(): array
    {
        return [
            'indexed with multibyte' => [
                '[0]登录[0]',
                '[0]登录[0][]',
            ],
            'multibyte with brackets' => [
                '登录[]',
                '登录[]',
            ],
            'multibyte with indexed brackets' => [
                '登录[0]',
                '登录[0][]',
            ],
            'multibyte without brackets' => [
                '登录',
                '登录[]',
            ],
        ];
    }

    /**
     * @return array<string, array{string}>
     */
    public static function idPrefix(): array
    {
        return [
            'empty' => [''],
            'multibyte' => ['título-'],
            'with separator' => ['prefix-'],
            'without separator' => ['prefix'],
        ];
    }

    /**
     * @return array<string, array{string, string, bool, string}>
     */
    public static function inputName(): array
    {
        return [
            'arrayable no prefix value age' => [
                '',
                'age',
                true,
                'age[]',
            ],
            'arrayable no prefix value dates[0]' => [
                '',
                'dates[0]',
                true,
                'dates[0][]',
            ],
            'arrayable with value [0]dates[0]' => [
                'TestForm',
                '[0]dates[0]',
                true,
                'TestForm[0][dates][0][]',
            ],
            'arrayable with value age' => [
                'TestForm',
                'age',
                true,
                'TestForm[age][]',
            ],
            'arrayable with value content' => [
                'TestForm',
                'content',
                true,
                'TestForm[content][]',
            ],
            'arrayable with value dates[0]' => [
                'TestForm',
                'dates[0]',
                true,
                'TestForm[dates][0][]',
            ],
            'arrayable with value multibyte' => [
                'TestForm',
                'mĄkA',
                true,
                'TestForm[mĄkA][]',
            ],
            'multibyte' => [
                'TestForm',
                'mĄkA',
                false,
                'TestForm[mĄkA]',
            ],
            'value [0]content' => [
                'TestForm',
                '[0]content',
                false,
                'TestForm[0][content]',
            ],
            'value [0]dates[0]' => [
                'TestForm',
                '[0]dates[0]',
                false,
                'TestForm[0][dates][0]',
            ],
            'value age' => [
                'TestForm',
                'age',
                false,
                'TestForm[age]',
            ],
            'value dates[0]' => [
                'TestForm',
                'dates[0]',
                false,
                'TestForm[dates][0]',
            ],
            'value no prefix dates[0]' => [
                '',
                'dates[0]',
                false,
                'dates[0]',
            ],
            'value no prefix value age' => [
                '',
                'age',
                false,
                'age',
            ],
        ];
    }
}
