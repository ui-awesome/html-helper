<?php

declare(strict_types=1);

namespace uiawesome\html\helper\tests\provider;

use Closure;
use Generator;
use PHPForge\Support\Stub\{BackedInteger, BackedString};
use Stringable;

use function bin2hex;
use function mb_chr;

/**
 * Data provider for {@see \uiawesome\html\helper\tests\AttributesTest} test cases.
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
                . ' style=\'style\' aria="aria" on="on" ng="ng"',
                [
                    'ng' => 'ng',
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
    public static function booleanValues(): array
    {
        return [
            'aria closure' => [
                ' aria-busy="false" aria-expanded="true"',
                [
                    'aria-busy' => static fn(): bool => false,
                    'aria-expanded' => static fn(): bool => true,
                ],
            ],
            'aria group' => [
                ' aria-busy="false" aria-expanded="true"',
                [
                    'aria' => [
                        'busy' => false,
                        'expanded' => true,
                    ],
                ],
            ],
            'aria name' => [
                ' aria-busy="false" aria-expanded="true"',
                [
                    'aria-busy' => false,
                    'aria-expanded' => true,
                ],
            ],
            'custom name and attribute that can have a value' => [
                ' download x-data',
                [
                    'download' => true,
                    'x-data' => true,
                ],
            ],
            'data group' => [
                ' data-off="false" data-on="true"',
                [
                    'data' => [
                        'off' => false,
                        'on' => true,
                    ],
                ],
            ],
            'data name' => [
                ' data-on',
                [
                    'data-off' => false,
                    'data-on' => true,
                ],
            ],
            'HTML boolean attributes' => [
                ' checked',
                [
                    'checked' => true,
                    'disabled' => false,
                ],
            ],
            'name that only contains the ARIA prefix' => [
                ' x-aria-expanded',
                [
                    'x-aria-busy' => false,
                    'x-aria-expanded' => true,
                ],
            ],
        ];
    }

    /**
     * @return array<string, array{string, mixed[]}>
     */
    public static function bothForms(): array
    {
        return [
            'event group first' => [
                ' onclick="second()"',
                [
                    'on' => ['click' => 'first()'],
                    'onclick' => 'second()',
                ],
            ],
            'group child named with the prefix' => [
                ' data-data-foo="1" aria-label="second"',
                [
                    'aria' => ['label' => 'first'],
                    'aria-label' => 'second',
                    'data' => ['data-foo' => '1'],
                ],
            ],
            'group first' => [
                ' id="x" aria-label="second"',
                [
                    'aria' => ['label' => 'first'],
                    'aria-label' => 'second',
                    'id' => 'x',
                ],
            ],
            'group first after another attribute' => [
                ' id="x" aria-label="second"',
                [
                    'id' => 'x',
                    'aria' => ['label' => 'first'],
                    'aria-label' => 'second',
                ],
            ],
            'group first with a member after the replaced one' => [
                ' aria-hidden="true" aria-label="second"',
                [
                    'aria' => [
                        'label' => 'first',
                        'hidden' => 'true',
                    ],
                    'aria-label' => 'second',
                ],
            ],
            'group last' => [
                ' id="x" data-size="1" data-role="second"',
                [
                    'data-role' => 'first',
                    'data' => [
                        'role' => 'second',
                        'size' => 1,
                    ],
                    'id' => 'x',
                ],
            ],
            'group last twice' => [
                ' data-role="second" data-size="2"',
                [
                    'data-role' => 'first',
                    'data-size' => 1,
                    'data' => [
                        'role' => 'second',
                        'size' => 2,
                    ],
                ],
            ],
            'group last with an empty string' => [
                '',
                [
                    'aria-label' => 'first',
                    'aria' => ['label' => ''],
                ],
            ],
            'group last with null' => [
                '',
                [
                    'aria-label' => 'first',
                    'aria' => ['label' => null],
                ],
            ],            'other attribute keeps its direct rendering' => [
                ' data-id="2"',
                [
                    'data' => ['id' => 1],
                    'data-id' => 2,
                    'data-off' => false,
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
            'class array without names' => [
                '',
                [
                    'class' => [
                        '',
                        null,
                        static fn(): string => '',
                    ],
                ],
            ],
            'closure returning an empty class' => [
                '',
                ['class' => static fn(): string => ''],
            ],
            'closure returning an empty string' => [
                ' alt=""',
                ['alt' => static fn(): string => ''],
            ],
            'empty arrays that hold a list or a group' => [
                '',
                [
                    'aria' => [],
                    'class' => [],
                    'data' => [],
                    'ng' => [],
                    'on' => [],
                    'style' => [],
                ],
            ],
            'empty class and style' => [
                ' id="x"',
                [
                    'class' => '',
                    'id' => 'x',
                    'style' => '',
                ],
            ],
            'empty strings in a group' => [
                ' data-y="0"',
                [
                    'aria' => ['label' => ''],
                    'data' => [
                        'value' => '',
                        'x' => static fn(): string => '',
                        'y' => 0,
                    ],
                    'on' => ['click' => ''],
                ],
            ],
            'empty strings that have a meaning' => [
                ' value="" href="" alt="" headers="" lang="" sandbox="" xml:lang=""',
                [
                    'alt' => '',
                    'headers' => '',
                    'href' => '',
                    'lang' => '',
                    'sandbox' => '',
                    'value' => '',
                    'xml:lang' => '',
                ],
            ],
            'empty strings without a meaning' => [
                ' src="a.png"',
                [
                    'aria-label' => '',
                    'crossorigin' => '',
                    'data-x' => '',
                    'disabled' => '',
                    'onclick' => '',
                    'placeholder' => '',
                    'src' => 'a.png',
                    'title' => '',
                    'x-data' => '',
                ],
            ],
            'false' => [
                '',
                [
                    'class' => false,
                    'hidden' => false,
                ],
            ],
            'null' => [
                '',
                [
                    'alt' => null,
                    'aria-label' => null,
                    'class' => null,
                    'data' => ['x' => null],
                    'title' => static fn(): string|null => null,
                ],
            ],
            'null and empty items next to class names' => [
                ' class="btn active"',
                [
                    'class' => [
                        null,
                        'btn',
                        '',
                        'active',
                        null,
                    ],
                ],
            ],
            'style array without declarations' => [
                '',
                [
                    'style' => [
                        'color' => null,
                        'width' => '',
                    ],
                ],
            ],
            'Stringable empty string' => [
                ' alt=""',
                [
                    'alt' => new class implements Stringable {
                        public function __toString(): string
                        {
                            return '';
                        }
                    },
                    'title' => new class implements Stringable {
                        public function __toString(): string
                        {
                            return '';
                        }
                    },
                ],
            ],
            'zero class name' => [
                ' class="0"',
                ['class' => ['0']],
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
     * @return array<string, array{string, string, string}>
     */
    public static function enumeratedBooleans(): array
    {
        return [
            'autocomplete' => [
                'autocomplete',
                'on',
                'off',
            ],
            'autocorrect' => [
                'autocorrect',
                'on',
                'off',
            ],
            'contenteditable' => [
                'contenteditable',
                'true',
                'false',
            ],
            'draggable' => [
                'draggable',
                'true',
                'false',
            ],
            'spellcheck' => [
                'spellcheck',
                'true',
                'false',
            ],
            'translate' => [
                'translate',
                'yes',
                'no',
            ],
            'writingsuggestions' => [
                'writingsuggestions',
                'true',
                'false',
            ],
        ];
    }

    /**
     * @return array<string, array{string, mixed[]}>
     */
    public static function groupMembers(): array
    {
        return [
            'event with and without its prefix' => [
                ' onclick="first()" onfocus="second()"',
                [
                    'on' => [
                        'onclick' => 'first()',
                        'focus' => 'second()',
                    ],
                ],
            ],
            'event group inside the event group' => [
                ' onfocus="first()" onclick="second()"',
                [
                    'on' => [
                        'focus' => 'first()',
                        'on' => ['click' => 'second()'],
                    ],
                ],
            ],
            'float under its full name' => [
                ' data-ratio="0.3" data-limit="INF"',
                [
                    'data-ratio' => 0.1 + 0.2,
                    'data-limit' => INF,
                ],
            ],
            'float in a group' => [
                ' data-ratio="0.3" data-limit="INF"',
                [
                    'data' => [
                        'ratio' => static fn(): float => 0.1 + 0.2,
                        'limit' => INF,
                    ],
                ],
            ],
            'member named like a group' => [
                " data-id=\"1\" data-ng='{\"model\":\"email\"}'",
                [
                    'data' => [
                        'id' => 1,
                        'ng' => ['model' => 'email'],
                    ],
                ],
            ],
            'member that starts with the prefix' => [
                ' data-id="1" data-data-id="2"',
                [
                    'data' => [
                        'id' => 1,
                        'data-id' => 2,
                    ],
                ],
            ],
            'member with a JSON value' => [
                " data-payload='{\"v\":\"ok\"}'",
                ['data' => ['payload' => ['v' => static fn(): string => 'ok']]],
            ],
        ];
    }

    /**
     * @return array<string, array{string}>
     */
    public static function hostileClassNames(): array
    {
        return [
            'attribute break' => ['" onmouseover="alert(1)" \' onfocus=\'alert(2)'],
            'entity' => ['&quot; &#39; &amp;'],
            'JSON' => ['{"a":"b"} ["c"]'],
            'tag break' => ['"><script>alert(1)</script>'],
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
            yield "class JSON after a name, {$label}" => [
                [
                    'class' => [
                        'btn',
                        $json,
                    ],
                ],
            ];
            yield "class JSON before a name, {$label}" => [
                [
                    'class' => [
                        $json,
                        'btn',
                    ],
                ],
            ];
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
     * @return Generator<string, array{mixed[], string}>
     */
    public static function invalidNames(): Generator
    {
        $characters = [
            "\u{0}", "\u{9}", "\u{A}", "\u{C}", "\u{D}", "\u{1F}", ' ', '"', "'", '/', '<', '=', '>', "\u{7F}", "\u{80}",
            "\u{9F}", "\u{FDD0}", "\u{FDEF}", "\xFF",
        ];

        for ($plane = 0; $plane <= 16; ++$plane) {
            $characters[] = mb_chr($plane * 0x10000 + 0xFFFE, 'UTF-8');
            $characters[] = mb_chr($plane * 0x10000 + 0xFFFF, 'UTF-8');
        }

        foreach ($characters as $character) {
            $label = bin2hex($character);

            foreach (["{$character}a", "a{$character}b", "a{$character}"] as $position => $name) {
                yield "bytes {$label}, position {$position}" => [
                    [$name => 'value'],
                    $name,
                ];
                yield "bytes {$label}, position {$position}, in a group" => [
                    ['data' => [$name => 'value']],
                    "data-{$name}",
                ];
            }
        }

        yield 'attribute break in a group' => [
            ['data' => ['key" onclick="alert(1)"' => 'value']],
            'data-key" onclick="alert(1)"',
        ];
        yield 'empty name' => [
            ['' => 'value'],
            '',
        ];

        foreach (['aria', 'data', 'ng', 'on'] as $group) {
            yield "empty name in the {$group} group" => [
                [$group => ['' => 'value']],
                '',
            ];
        }

        yield 'list entry' => [
            ['id' => 'x', 'checked'],
            '0',
        ];
        yield 'name with a boolean value' => [
            ['a b' => false],
            'a b',
        ];
        yield 'name with a null value' => [
            ['a b' => null],
            'a b',
        ];
        yield 'name with a null value in a group' => [
            ['data' => ['a b' => null]],
            'data-a b',
        ];
        yield 'prefix without a name, aria' => [
            ['aria-' => 'value'],
            'aria-',
        ];
        yield 'prefix without a name, data' => [
            ['data-' => 'value'],
            'data-',
        ];
        yield 'prefix without a name, uppercase' => [
            ['DATA-' => 'value'],
            'DATA-',
        ];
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
     * @return array<string, array{list<mixed[]>, mixed[]}>
     */
    public static function merge(): array
    {
        return [
            'booleans under a full name stay booleans, except for ARIA' => [
                [
                    [
                        'aria-hidden' => true,
                        'data-menu' => false,
                        'hidden' => true,
                    ],
                    [
                        'data-menu' => true,
                        'data-off' => false,
                    ],
                ],
                [
                    'aria-hidden' => 'true',
                    'data-menu' => true,
                    'hidden' => true,
                    'data-off' => false,
                ],
            ],
            'booleans of an enumerated attribute are its keywords' => [
                [
                    [
                        'draggable' => true,
                        'spellcheck' => false,
                    ],
                ],
                [
                    'draggable' => 'true',
                    'spellcheck' => 'false',
                ],
            ],
            'booleans from a closure stay booleans' => [
                [
                    [
                        'data-nested' => static fn(): Closure => static fn(): bool => false,
                        'data-off' => static fn(): bool => false,
                        'data-on' => static fn(): bool => true,
                    ],
                ],
                [
                    'data-nested' => false,
                    'data-off' => false,
                    'data-on' => true,
                ],
            ],
            'booleans of a group are text' => [
                [
                    [
                        'data' => [
                            'off' => false,
                            'on' => true,
                        ],
                    ],
                ],
                [
                    'data-off' => 'false',
                    'data-on' => 'true',
                ],
            ],
            'classes accumulate' => [
                [
                    ['class' => 'btn'],
                    [
                        'class' => [
                            'btn',
                            'btn-primary',
                        ],
                    ],
                    ['class' => BackedString::VALUE],
                ],
                ['class' => 'btn btn-primary value'],
            ],
            'empty class keeps the others' => [
                [
                    ['class' => 'btn'],
                    ['class' => ''],
                ],
                ['class' => 'btn'],
            ],
            'empty string wins' => [
                [
                    [
                        'alt' => 'Chair',
                        'title' => 'Aeron',
                    ],
                    [
                        'alt' => '',
                        'title' => '',
                    ],
                ],
                [
                    'alt' => '',
                    'title' => '',
                ],
            ],
            'group replaces a full name' => [
                [
                    [
                        'aria-label' => 'first',
                        'data-id' => 1,
                    ],
                    [
                        'aria' => ['label' => 'second'],
                        'data' => ['id' => null],
                    ],
                ],
                ['aria-label' => 'second'],
            ],
            'last value wins' => [
                [
                    [
                        'id' => 'first',
                        'title' => 'kept',
                    ],
                    ['id' => 'second'],
                    [
                        'id' => 'third',
                        'hidden' => true,
                    ],
                ],
                [
                    'id' => 'third',
                    'title' => 'kept',
                    'hidden' => true,
                ],
            ],
            'no layers' => [
                [],
                [],
            ],
            'null removes' => [
                [
                    [
                        'class' => 'btn',
                        'id' => 'first',
                    ],
                    [
                        'class' => null,
                        'id' => null,
                    ],
                ],
                [],
            ],
            'null then a value' => [
                [
                    ['class' => 'btn'],
                    ['class' => null],
                    ['class' => 'link'],
                ],
                ['class' => 'link'],
            ],
            'one layer in full names' => [
                [
                    [
                        'aria' => ['expanded' => false],
                        'on' => ['click' => 'open()'],
                        'title' => null,
                    ],
                ],
                [
                    'aria-expanded' => 'false',
                    'onclick' => 'open()',
                ],
            ],
            'Stringable class accumulates' => [
                [
                    ['class' => 'btn'],
                    [
                        'class' => new class implements Stringable {
                            public function __toString(): string
                            {
                                return 'btn-lg wide';
                            }
                        },
                    ],
                ],
                ['class' => 'btn btn-lg wide'],
            ],
        ];
    }

    /**
     * @return array<string, array{mixed[], mixed[], 2?: bool}>
     */
    public static function normalizeAttributes(): array
    {
        return [
            'aria boolean values with encode false' => [
                [
                    'aria-busy' => false,
                    'aria-expanded' => true,
                ],
                [
                    'aria-busy' => 'false',
                    'aria-expanded' => 'true',
                ],
                false,
            ],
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
                    'data' => ['active' => false],
                ],
                ['data-active' => 'false'],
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
                ['data-user' => 'admin'],
            ],
            'data expansion with null value' => [
                [
                    'data' => ['user' => null],
                ],
                [],
            ],
            'empty string with encode false' => [
                [
                    'alt' => '',
                    'class' => '',
                    'title' => '',
                ],
                ['alt' => ''],
                false,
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
            'on expansion array json encoding with encode false' => [
                [
                    'on' => ['click' => ['payload' => '<tag>']],
                ],
                ['onclick' => '{"payload":"<tag>"}'],
                false,
            ],
            'on expansion array json encoding with encode true' => [
                [
                    'on' => ['click' => ['payload' => '<tag>']],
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
                ['class' => static fn(): array => ['dynamic-class']],
            ],
            'closure with boolean (false)' => [
                '',
                ['disabled' => static fn(): bool => false],
            ],
            'closure with boolean (true)' => [
                ' disabled',
                ['disabled' => static fn(): bool => true],
            ],
            'closure with empty string' => [
                '',
                ['title' => static fn(): string => ''],
            ],
            'closure with enum' => [
                ' type="value"',
                ['type' => static fn(): BackedString => BackedString::VALUE],
            ],
            'closure with float' => [
                ' data-value="0.42"',
                ['data-value' => static fn(): float => 0.42],
            ],
            'closure with integer' => [
                ' tabindex="5"',
                ['tabindex' => static fn(): int => 5],
            ],
            'closure with null' => [
                '',
                ['readonly' => static fn(): bool|null => null],
            ],
            'closure with string' => [
                ' data-value="dynamic"',
                ['data-value' => static fn(): string => 'dynamic'],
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
                " src=\"xyz\" data-ng='{\"a\":1,\"b\":\"c\"}'",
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
                ['style' => ['flag' => true]],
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
                ['style' => ['nullable' => null]],
            ],
            'style with special characters' => [
                ' style=\'font-family: Times &amp; Serif;\'',
                ['style' => ['font-family' => 'Times & Serif']],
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

    /**
     * @return Generator<string, array{string, mixed[]}>
     */
    public static function validNames(): Generator
    {
        $names = [
            '#ref',
            '$el',
            '(click)',
            '123-x',
            ':class',
            '@click.prevent',
            '[value]',
            '_x',
            'DATA-X',
            'a',
            'aria-',
            'data-',
            'data-on:click',
            'data-userId',
            'v-on:click.once',
            'x-on:click',
            'xlink:href',
            'xml:lang',
            '~x',
            'é',
            "a\u{A0}",
            "a\u{FDCF}",
            "a\u{FDF0}",
            "a\u{FFFD}",
            "a\u{10000}",
            "a\u{10FFFD}",
        ];

        foreach ($names as $name) {
            if ($name !== 'aria-' && $name !== 'data-') {
                yield $name => [
                    " {$name}=\"value\"",
                    [$name => 'value'],
                ];
            }

            yield "{$name} in a group" => [
                " data-{$name}=\"value\"",
                ['data' => [$name => 'value']],
            ];
        }

        yield 'number in a group' => [
            ' data-5="value"',
            ['data' => [5 => 'value']],
        ];
        yield 'number in the on group' => [
            ' on5="value"',
            ['on' => [5 => 'value']],
        ];
    }
}
