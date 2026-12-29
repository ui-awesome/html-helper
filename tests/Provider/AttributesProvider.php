<?php

declare(strict_types=1);

namespace UIAwesome\Html\Helper\Tests\Provider;

use Generator;
use PHPForge\Support\Stub\{BackedInteger, BackedString};
use Stringable;

/**
 * Data provider for {@see \UIAwesome\Html\Helper\Tests\AttributesTest} test cases.
 */
final class AttributesProvider
{
    /**
     * Strings that break JSON or HTML when they are not encoded, or change when they are encoded twice.
     */
    private const array HOSTILE_STRINGS = [
        'ampersand' => 'Salt & Pepper',
        'apostrophe' => "it's",
        'attribute break' => "\" onmouseover=\"alert(1)\" ' onfocus='alert(2)",
        'backslash' => 'C:\temp\new',
        'double quote' => 'Aeron "Remastered"',
        'entity' => '&amp; &lt;b&gt; &quot; &#39;',
        'line breaks' => "first\nsecond\r\nthird",
        'script end' => '</script><script>alert(1)</script>',
        'tag' => '<b>bold</b>',
        'unicode' => "Ünïcödé 東京 🚀 \u{2028}",
        'unicode escape' => '\u0022 \u003C',
    ];

    /**
     * @return array<string, array{string, mixed[]}>
     */
    public static function attributeOrdering(): array
    {
        return [
            'every prioritized attribute in reverse order' => [
                ' class="class" id="id" name="name" type="type" http-equiv="http-equiv" value="value" href="href"'
                . ' src="src" for="for" title="title" alt="alt" role="role" tabindex="tabindex" srcset="srcset"'
                . ' form="form" action="action" method="method" selected="selected" checked="checked"'
                . ' readonly="readonly" disabled="disabled" multiple="multiple" size="size" maxlength="maxlength"'
                . ' width="width" height="height" rows="rows" cols="cols" rel="rel" as="as" media="media" data="data"'
                . ' style=\'style\' aria="aria" on="on" data-ng="data-ng" ng="ng"',
                [
                    'ng' => 'ng',
                    'data-ng' => 'data-ng',
                    'on' => 'on',
                    'aria' => 'aria',
                    'style' => 'style',
                    'data' => 'data',
                    'media' => 'media',
                    'as' => 'as',
                    'rel' => 'rel',
                    'cols' => 'cols',
                    'rows' => 'rows',
                    'height' => 'height',
                    'width' => 'width',
                    'maxlength' => 'maxlength',
                    'size' => 'size',
                    'multiple' => 'multiple',
                    'disabled' => 'disabled',
                    'readonly' => 'readonly',
                    'checked' => 'checked',
                    'selected' => 'selected',
                    'method' => 'method',
                    'action' => 'action',
                    'form' => 'form',
                    'srcset' => 'srcset',
                    'tabindex' => 'tabindex',
                    'role' => 'role',
                    'alt' => 'alt',
                    'title' => 'title',
                    'for' => 'for',
                    'src' => 'src',
                    'href' => 'href',
                    'value' => 'value',
                    'http-equiv' => 'http-equiv',
                    'type' => 'type',
                    'name' => 'name',
                    'id' => 'id',
                    'class' => 'class',
                ],
            ],
            'integer keys skipped without changing the order' => [
                ' class="class" title="title"',
                [
                    5 => 'five',
                    'title' => 'title',
                    0 => 'zero',
                    'class' => 'class',
                ],
            ],
            'last prioritized attribute before unprioritized ones' => [
                ' ng="ng" zzz="zzz"',
                [
                    'zzz' => 'zzz',
                    'ng' => 'ng',
                ],
            ],
            'multiple attributes in order' => [
                ' class="class" id="id" name="name" height="height" data-tests="data-tests"',
                [
                    'id' => 'id',
                    'class' => 'class',
                    'data-tests' => 'data-tests',
                    'name' => 'name',
                    'height' => 'height',
                ],
            ],
            'single attribute' => [
                ' title="title"',
                ['title' => 'title'],
            ],
            'two attributes in reverse priority order' => [
                ' class="class" id="id"',
                [
                    'id' => 'id',
                    'class' => 'class',
                ],
            ],
            'unprioritized attributes in their original order' => [
                ' class="class" id="id" zeta="zeta" data-b="data-b" alpha="alpha"',
                [
                    'zeta' => 'zeta',
                    'data-b' => 'data-b',
                    'id' => 'id',
                    'alpha' => 'alpha',
                    'class' => 'class',
                ],
            ],
        ];
    }

    /**
     * @return array<string, array{string, mixed[]}>
     */
    public static function emptyAndNullValues(): array
    {
        return [
            'empty attribute name' => [
                '',
                ['' => 'value'],
            ],
            'empty attribute value' => [
                '',
                ['empty' => ''],
            ],
            'empty class array' => [
                '',
                ['class' => []],
            ],
            'invalid attribute name' => [
                ' valid="ok"',
                [
                    'valid' => 'ok',
                    '123-invalid' => 'bad',
                ],
            ],
            'null attribute value' => [
                '',
                ['null' => null],
            ],
        ];
    }

    /**
     * @return array<string, array{string, mixed[]}>
     */
    public static function enumAttribute(): array
    {
        return [
            'enum in class array' => [
                ' class="btn value"',
                [
                    'class' => [
                        'btn',
                        BackedString::VALUE,
                    ],
                ],
            ],
            'enum in data attribute' => [
                ' data-theme="value"',
                [
                    'data' => ['theme' => BackedString::VALUE],
                ],
            ],
            'enum in style' => [
                ' style=\'width: value;\'',
                [
                    'style' => ['width' => BackedString::VALUE],
                ],
            ],
            'mixed values' => [
                ' class="value primary" data-theme="value"',
                [
                    'class' => [
                        BackedString::VALUE,
                        'primary',
                    ],
                    'data' => ['theme' => BackedString::VALUE],
                ],
            ],
            'numeric enum' => [
                ' cols="1"',
                ['cols' => BackedInteger::VALUE],
            ],
            'single enum' => [
                ' type="value"',
                ['type' => BackedString::VALUE],
            ],
        ];
    }

    /**
     * @return Generator<string, array{mixed[]}>
     */
    public static function hostileValues(): Generator
    {
        foreach (self::HOSTILE_STRINGS as $label => $string) {
            $json = [$string => $string];

            yield "aria JSON, {$label}" => [['aria' => ['x' => $json]]];
            yield "aria value, {$label}" => [['aria' => ['x' => $string]]];
            yield "class item, {$label}" => [['class' => ['btn', $string]]];
            yield "class JSON after a name, {$label}" => [['class' => ['btn', $json]]];
            yield "class JSON before a name, {$label}" => [['class' => [$json, 'btn']]];
            yield "closure value, {$label}" => [['title' => static fn(): string => $string]];
            yield "data JSON, {$label}" => [['data' => ['x' => $json]]];
            yield "data value, {$label}" => [['data' => ['x' => $string]]];
            yield "event JSON, {$label}" => [['on' => ['click' => $json]]];
            yield "event value, {$label}" => [['on' => ['click' => $string]]];
            yield "plain JSON, {$label}" => [['x-config' => $json]];
            yield "plain value, {$label}" => [['title' => $string]];
            yield "style JSON, {$label}" => [['style' => ['--x' => $json]]];
            yield "style property, {$label}" => [['style' => [$string => 'red']]];
            yield "style value, {$label}" => [['style' => ['content' => $string]]];
        }
    }

    /**
     * @return Generator<string, array{string, mixed[], mixed[]}>
     */
    public static function jsonRoundTrip(): Generator
    {
        foreach (self::HOSTILE_STRINGS as $label => $string) {
            $value = $string;

            for ($depth = 1; $depth <= 3; ++$depth) {
                $value = [$string => $value, 'list' => [$value]];

                yield "aria, {$label}, depth {$depth}" => [
                    'aria-x',
                    ['aria' => ['x' => $value]],
                    $value,
                ];
                yield "data, {$label}, depth {$depth}" => [
                    'data-x',
                    ['data' => ['x' => $value]],
                    $value,
                ];
                yield "plain name, {$label}, depth {$depth}" => [
                    'x-config',
                    ['x-config' => $value],
                    $value,
                ];
            }
        }
    }

    /**
     * @return array<string, array{string, mixed[]}>
     */
    public static function maliciousValues(): array
    {
        return [
            'malicious class value with XSS' => [
                ' class="safe &lt;svg/onload=alert()&gt;"',
                [
                    'class' => [
                        'safe',
                        '<svg/onload=alert()>',
                    ],
                ],
            ],
            'malicious data attribute key' => [
                '',
                [
                    'data' => ['key" onclick="alert(1)"' => 'value'],
                ],
            ],
            'nested array with script tag' => [
                ' data-key=\'{"sub":"\u003Cscript\u003E"}\'',
                [
                    'data' => [
                        'key' => ['sub' => '<script>'],
                    ],
                ],
            ],
        ];
    }

    /**
     * @return array<string, array{mixed[], mixed[], 2?: bool}>
     */
    public static function normalizeAttributes(): array
    {
        return [
            'boolean false (removed)' => [
                ['disabled' => false],
                [],
            ],
            'boolean true (preserved as bool)' => [
                ['checked' => true],
                ['checked' => true],
            ],
            'class array flattened' => [
                [
                    'class' => [
                        'btn',
                        'btn-primary',
                    ],
                ],
                ['class' => 'btn btn-primary'],
            ],
            'class array item serialized' => [
                [
                    'class' => [
                        ['state' => 'active'],
                    ],
                ],
                ['class' => '{&quot;state&quot;:&quot;active&quot;}'],
            ],
            'class array item serialized with encode false' => [
                [
                    'class' => [
                        'btn',
                        ['state' => '<b>'],
                    ],
                ],
                ['class' => 'btn {"state":"\u003Cb\u003E"}'],
                false,
            ],
            'closure string encoded once' => [
                ['title' => static fn(): string => 'R&amp;D'],
                ['title' => 'R&amp;amp;D'],
            ],
            'closure string with encode false' => [
                ['title' => static fn(): string => 'R&D'],
                ['title' => 'R&D'],
                false,
            ],
            'data attribute with boolean true' => [
                [
                    'data' => [
                        'active' => true,
                    ],
                ],
                [
                    'data-active' => 'true',
                ],
                true,
            ],
            'data attribute with boolean false' => [
                [
                    'data' => [
                        'active' => false,
                    ],
                ],
                [
                    'data-active' => 'false',
                ],
                true,
            ],
            'data expansion' => [
                [
                    'data' => [
                        'id' => 1,
                        'user' => 'admin',
                    ],
                ],
                [
                    'data-id' => '1',
                    'data-user' => 'admin',
                ],
            ],
            'data expansion with stringable value' => [
                [
                    'data' => [
                        'user' => new class {
                            public function __toString(): string
                            {
                                return 'admin';
                            }
                        },
                    ],
                ],
                [
                    'data-user' => 'admin',
                ],
            ],
            'data expansion with null value' => [
                [
                    'data' => [
                        'user' => null,
                    ],
                ],
                [],
            ],
            'encode false (Raw for SVG/DOM)' => [
                ['title' => '<script>'],
                ['title' => '<script>'],
                false,
            ],
            'encode true (HTML entities)' => [
                ['title' => '<script>'],
                ['title' => '&lt;script&gt;'],
                true,
            ],
            'enum' => [
                ['value' => BackedString::VALUE],
                ['value' => 'value'],
            ],
            'enum inside class array' => [
                [
                    'class' => [
                        'btn',
                        BackedString::VALUE,
                    ],
                ],
                ['class' => 'btn value'],
            ],
            'data attribute with float rounded as string' => [
                ['data' => ['ratio' => 0.1 + 0.2]],
                ['data-ratio' => '0.3'],
            ],
            'enum inside data array' => [
                ['data' => ['size' => BackedString::VALUE]],
                ['data-size' => 'value'],
            ],
            'generic array attribute with encode false' => [
                ['my-attr' => ['<tag>']],
                ['my-attr' => '["<tag>"]'],
                false,
            ],
            'json flags in generic array with encode true' => [
                ['data' => ['tags' => ['<tag>']]],
                ['data-tags' => '["\u003Ctag\u003E"]'],
                true,
            ],
            'json flags in style array with encode true' => [
                ['style' => ['--custom' => ['<val>']]],
                ['style' => '--custom: ["\u003Cval\u003E"];'],
                true,
            ],
            'nested json with encode false' => [
                [
                    'data' => [
                        'config' => [
                            'key' => '<val>',
                        ],
                    ],
                ],
                ['data-config' => '{"key":"<val>"}'],
                false,
            ],
            'numeric attribute name' => [
                [
                    0 => 'value',
                    'class' => 'btn',
                ],
                ['class' => 'btn'],
            ],
            'on expansion array json encoding with encode false' => [
                [
                    'on' => [
                        'click' => ['payload' => '<tag>'],
                    ],
                ],
                ['onclick' => '{"payload":"<tag>"}'],
                false,
            ],
            'on expansion array json encoding with encode true' => [
                [
                    'on' => [
                        'click' => ['payload' => '<tag>'],
                    ],
                ],
                ['onclick' => '{"payload":"\u003Ctag\u003E"}'],
                true,
            ],
            'on expansion keeps exact key on' => [
                ['on' => ['on' => 'handleOn()']],
                ['on' => 'handleOn()'],
            ],
            'on expansion preserves prefixed key' => [
                ['on' => ['onclick' => 'handleClick()']],
                ['onclick' => 'handleClick()'],
            ],
            'on expansion supports boolean true value' => [
                ['on' => ['change' => true]],
                ['onchange' => 'true'],
            ],
            'on expansion supports float value' => [
                ['on' => ['wheel' => 3.14]],
                ['onwheel' => '3.14'],
            ],
            'on expansion supports integer value' => [
                ['on' => ['keyup' => 13]],
                ['onkeyup' => '13'],
            ],
            'on expansion with short event key' => [
                ['on' => ['click' => 'handleClick()']],
                ['onclick' => 'handleClick()'],
            ],
            'plain string with existing entity double encoded' => [
                ['title' => 'Tom &amp; Jerry'],
                ['title' => 'Tom &amp;amp; Jerry'],
                true,
            ],
            'plain string with invalid UTF-8 with encode false' => [
                ['title' => "bad \xFF byte"],
                ['title' => "bad \xFF byte"],
                false,
            ],
            'plain string with invalid UTF-8 with encode true' => [
                ['title' => "bad \xFF byte"],
                ['title' => "bad \u{FFFD} byte"],
                true,
            ],
            'plain string with special characters with encode false' => [
                ['title' => '<b> & "q" \'s\''],
                ['title' => '<b> & "q" \'s\''],
                false,
            ],
            'plain string with special characters with encode true' => [
                ['title' => '<b> & "q" \'s\''],
                ['title' => '&lt;b&gt; &amp; &quot;q&quot; &apos;s&apos;'],
                true,
            ],
            'simple string' => [
                ['id' => 'my-id'],
                ['id' => 'my-id'],
            ],
            'stringable encoding with encode true' => [
                [
                    'data' => [
                        'val' => new class implements Stringable {
                            public function __toString(): string
                            {
                                return '<x>';
                            }
                        },
                    ],
                ],
                ['data-val' => '&lt;x&gt;'],
                true,
            ],
            'style array flattened' => [
                [
                    'style' => [
                        'color' => 'red',
                        'background' => 'blue',
                    ],
                ],
                ['style' => 'color: red; background: blue;'],
            ],
            'style property name encoding with encode true' => [
                ['style' => ['<prop>' => 'val']],
                ['style' => '&lt;prop&gt;: val;'],
                true,
            ],
            'zero string value' => [
                ['value' => '0'],
                ['value' => '0'],
            ],
        ];
    }

    /**
     * @return array<string, array{string, mixed[]}>
     */
    public static function renderTagAttributes(): array
    {
        return [
            'boolean' => [
                ' checked disabled required="yes"',
                [
                    'checked' => true,
                    'disabled' => true,
                    'hidden' => false,
                    'required' => 'yes',
                ],
            ],
            'class array' => [
                ' class="first second"',
                [
                    'class' => [
                        'first',
                        'second',
                    ],
                ],
            ],
            'closure with array' => [
                ' class="dynamic-class"',
                [
                    'class' => static fn(): array => ['dynamic-class'],
                ],
            ],
            'closure with boolean (false)' => [
                '',
                [
                    'disabled' => static fn(): bool => false,
                ],
            ],
            'closure with boolean (true)' => [
                ' disabled',
                [
                    'disabled' => static fn(): bool => true,
                ],
            ],
            'closure with empty string' => [
                '',
                [
                    'title' => static fn(): string => '',
                ],
            ],
            'closure with enum' => [
                ' type="value"',
                [
                    'type' => static fn(): BackedString => BackedString::VALUE,
                ],
            ],
            'closure with float' => [
                ' data-value="0.42"',
                [
                    'data-value' => static fn(): float => 0.42,
                ],
            ],
            'closure with integer' => [
                ' tabindex="5"',
                [
                    'tabindex' => static fn(): int => 5,
                ],
            ],
            'closure with null' => [
                '',
                [
                    'readonly' => static fn(): bool|null => null,
                ],
            ],
            'closure with string' => [
                ' data-value="dynamic"',
                [
                    'data-value' => static fn(): string => 'dynamic',
                ],
            ],
            'data with array and scalar' => [
                ' data-a="0" data-b=\'[1,2]\' data-d="99.99" any="42"',
                [
                    'class' => [],
                    'style' => [],
                    'data' => [
                        'a' => 0,
                        'b' => [
                            1,
                            2,
                        ],
                        'c' => null,
                        'd' => 99.99,
                    ],
                    'any' => 42,
                ],
            ],
            'data with empty array' => [
                ' data-foo=\'[]\'',
                ['data' => ['foo' => []]],
            ],
            'float' => [
                ' width="99.99"',
                ['width' => 99.99],
            ],
            'integer' => [
                ' height="100"',
                ['height' => 100],
            ],
            'mixed with arrays' => [
                ' class="a b" id="x" data-a="1" data-b="2" style=\'width: 100px;\' any=\'[1,2]\'',
                [
                    'id' => 'x',
                    'class' => [
                        'a',
                        'b',
                    ],
                    'data' => [
                        'a' => 1,
                        'b' => 2,
                    ],
                    'style' => ['width' => '100px'],
                    'any' => [
                        1,
                        2,
                    ],
                ],
            ],
            'numeric and string' => [
                ' name="position" value="42"',
                [
                    'value' => 42,
                    'name' => 'position',
                ],
            ],
            'src and aria' => [
                ' src="xyz" aria-a="1" aria-b="c"',
                [
                    'src' => 'xyz',
                    'aria' => [
                        'a' => 1,
                        'b' => 'c',
                    ],
                ],
            ],
            'src and data' => [
                ' src="xyz" data-a="1" data-b="c"',
                [
                    'src' => 'xyz',
                    'data' => [
                        'a' => 1,
                        'b' => 'c',
                    ],
                ],
            ],
            'src and data-ng' => [
                ' src="xyz" data-ng-a="1" data-ng-b="c"',
                [
                    'src' => 'xyz',
                    'data-ng' => [
                        'a' => 1,
                        'b' => 'c',
                    ],
                ],
            ],
            'src and ng' => [
                ' src="xyz" ng-a="1" ng-b="c"',
                [
                    'src' => 'xyz',
                    'ng' => [
                        'a' => 1,
                        'b' => 'c',
                    ],
                ],
            ],
            'src and on' => [
                ' src="xyz" onclick="handleClick()" onsubmit="return false"',
                [
                    'src' => 'xyz',
                    'on' => [
                        'click' => 'handleClick()',
                        'onsubmit' => 'return false',
                    ],
                ],
            ],
            'stringable attribute' => [
                ' alt="an image"',
                ['alt' => new class {
                    public function __toString(): string
                    {
                        return 'an image';
                    }
                },
                ],
            ],
        ];
    }

    /**
     * @return array<string, array{string, mixed[]}>
     */
    public static function styleAttributes(): array
    {
        return [
            'style array with scalar values' => [
                ' style=\'width: 100px; height: 200px;\'',
                [
                    'style' => [
                        'width' => '100px',
                        'height' => '200px',
                    ],
                ],
            ],
            'style with array value' => [
                ' style=\'complex-property: ["value1","value2"];\'',
                [
                    'style' => [
                        'complex-property' => [
                            'value1',
                            'value2',
                        ],
                    ],
                ],
            ],
            'style with boolean value' => [
                ' style=\'flag: true;\'',
                [
                    'style' => ['flag' => true],
                ],
            ],
            'style with float value' => [
                ' style=\'opacity: 0.5; font-size: 1.5;\'',
                [
                    'style' => [
                        'opacity' => 0.5,
                        'font-size' => 1.5,
                    ],
                ],
            ],
            'style with nested array value' => [
                ' style=\'config: {"nested":{"key":"value"}};\'',
                [
                    'style' => [
                        'config' => [
                            'nested' => ['key' => 'value'],
                        ],
                    ],
                ],
            ],
            'style with null value' => [
                '',
                [
                    'style' => ['nullable' => null],
                ],
            ],
            'style with special characters' => [
                ' style=\'font-family: Times &amp; Serif;\'',
                [
                    'style' => ['font-family' => 'Times & Serif'],
                ],
            ],
            'style with stringable value' => [
                ' style=\'content: stringable value;\'',
                [
                    'style' => [
                        'content' => new class {
                            public function __toString(): string
                            {
                                return 'stringable value';
                            }
                        },
                    ],
                ],
            ],
        ];
    }
}
