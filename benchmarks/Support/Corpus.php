<?php

declare(strict_types=1);

namespace UIAwesome\Html\Helper\Benchmarks\Support;

use BackedEnum;
use Closure;
use InvalidArgumentException;
use Stringable;
use UIAwesome\Html\Helper\{
    AttributeBag,
    Attributes,
    CSSClass,
    Encode,
    Enum,
    LineBreakNormalizer,
    Naming,
    Template,
    Validator,
};
use UnexpectedValueException;
use UnitEnum;

use function array_column;
use function array_keys;
use function count;
use function implode;
use function in_array;
use function intdiv;
use function is_array;
use function is_string;
use function sprintf;
use function str_repeat;
use function var_export;

/**
 * Deterministic inputs shared by the Tally and PHPBench suites.
 *
 * Every case is a batch of calls to one public helper, built from literals and fixed arithmetic, without randomness or
 * the clock, so each run measures the same work. The cases weigh the hot path of the consumer packages: rendering
 * attribute arrays, which every rendered tag goes through, followed by encoding, CSS class merging, attribute bag
 * updates and allow-list validation. `Naming::generateId()` has no case: it waits for the clock to change.
 *
 * Each case lists distinct inputs with the exact output each one must return, and repeats them so that the batch does
 * enough work for a stable count. {@see verify()} runs the batch once, outside the measured region, and compares every
 * output, so a benchmark cannot silently measure an error path. {@see unchecked()} gives the cases listed by
 * {@see checksUtf8()} their own copy of every string, so that each call pays for the UTF-8 check.
 */
final class Corpus
{
    /**
     * @var array<string, array{string, int}> Operation and number of repetitions of each case, keyed by its name.
     */
    private const array CASES = [
        'attributes-typical-tags' => ['attributes-render', 25],
        'attributes-flat-one' => ['attributes-render', 50],
        'attributes-flat-four' => ['attributes-render', 40],
        'attributes-flat-eight' => ['attributes-render', 30],
        'attributes-many' => ['attributes-render', 20],
        'attributes-class-array' => ['attributes-render', 50],
        'attributes-style-array' => ['attributes-render', 50],
        'attributes-prefixed-arrays' => ['attributes-render', 40],
        'attributes-boolean-null' => ['attributes-render', 50],
        'attributes-enum-values' => ['attributes-render', 50],
        'attributes-escaping' => ['attributes-render', 50],
        'attributes-multibyte' => ['attributes-render', 40],
        'attributes-svg-path' => ['attributes-render', 40],
        'attributes-normalize-raw' => ['attributes-normalize-raw', 50],
        'attributes-normalize-raw-strings' => ['attributes-normalize-raw', 50],
        'attributes-page' => ['attributes-render', 1],
        'attributes-page-tailwind' => ['attributes-render', 1],
        'attribute-bag-builder' => ['attribute-bag-builder', 50],
        'attribute-bag-set-many-replace' => ['attribute-bag-set-many-replace', 50],
        'attribute-bag-normalize-key' => ['attribute-bag-normalize-key', 100],
        'css-class-add-string' => ['css-class-add', 50],
        'css-class-add-array' => ['css-class-add', 50],
        'css-class-add-tailwind' => ['css-class-add', 50],
        'css-class-add-fallback' => ['css-class-add', 50],
        'css-class-render' => ['css-class-render', 50],
        'encode-content-short' => ['encode-content', 100],
        'encode-content-long' => ['encode-content', 4],
        'encode-value-short' => ['encode-value', 100],
        'encode-value-multibyte' => ['encode-value', 100],
        'enum-normalize' => ['enum-normalize', 50],
        'line-break-text' => ['line-break', 50],
        'line-break-invalid-utf8' => ['line-break', 50],
        'naming-input-name-id' => ['naming-input-name-id', 50],
        'naming-convert-pattern' => ['naming-convert-pattern', 50],
        'naming-class-and-arrayable-name' => ['naming-class-and-arrayable-name', 100],
        'template-element' => ['template-render', 100],
        'template-field' => ['template-render', 50],
        'validator-one-of' => ['validator-one-of', 50],
        'validator-one-of-empty-medium' => ['validator-one-of', 50],
        'validator-one-of-empty-large' => ['validator-one-of', 15],
        'validator-one-of-int-list' => ['validator-one-of', 100],
        'validator-one-of-pure-enum' => ['validator-one-of', 100],
        'validator-one-of-stringable-item' => ['validator-one-of', 100],
        'validator-one-of-reject-small' => ['validator-one-of-reject', 60],
        'validator-one-of-reject-medium' => ['validator-one-of-reject', 40],
        'validator-one-of-reject-large' => ['validator-one-of-reject', 12],
        'validator-one-of-enum' => ['validator-one-of-enum', 100],
        'validator-one-of-enum-empty' => ['validator-one-of-enum', 150],
        'validator-one-of-enum-instance' => ['validator-one-of-enum', 100],
        'validator-one-of-enum-stringable' => ['validator-one-of-enum', 150],
        'validator-one-of-enum-reject-medium' => ['validator-one-of-enum-reject', 15],
        'validator-one-of-enum-reject-large' => ['validator-one-of-enum-reject', 5],
        'validator-one-of-enum-reject-type' => ['validator-one-of-enum-reject', 8],
        'validator-numeric' => ['validator-numeric', 50],
    ];

    /**
     * @var list<string> Cases whose helpers check UTF-8 validity of their strings, so each call needs its own copy.
     */
    private const array UTF8_CHECKED = [
        'css-class-add-array',
        'css-class-add-fallback',
        'css-class-add-string',
        'css-class-add-tailwind',
        'naming-input-name-id',
    ];

    /**
     * Builds the batch of a case: its distinct inputs, repeated.
     *
     * @param string $case Case name from {@see caseNames()}.
     *
     * @throws InvalidArgumentException if the name is unknown.
     *
     * @return list<mixed> Inputs, one per call.
     */
    public static function batch(string $case): array
    {
        return self::repeat(array_column(self::pairs($case), 0), self::definition($case)[1]);
    }

    /**
     * @return list<string> Names of the cases, in a stable order.
     */
    public static function caseNames(): array
    {
        return array_keys(self::CASES);
    }

    /**
     * Returns whether the helpers of a case check UTF-8 validity of their strings, so each call needs its own copy.
     *
     * A successful UTF-8 check by PCRE marks the string instance, and later checks of that instance return at once. In
     * this package, the class names of `CSSClass::add()` and the property of `Naming::generateInputName()` and
     * `Naming::generateInputId()` are checked; the other helpers do not read or set the mark, as an instruction count
     * of each helper with a fresh and with an already checked string showed.
     *
     * @param string $case Case name from {@see caseNames()}.
     */
    public static function checksUtf8(string $case): bool
    {
        return in_array($case, self::UTF8_CHECKED, true);
    }

    /**
     * Runs the batch of a case through the public helpers.
     *
     * @param string $case Case name from {@see caseNames()}.
     * @param list<mixed> $batch Batch from {@see batch()} or {@see unchecked()}.
     *
     * @throws InvalidArgumentException if the name is unknown.
     *
     * @return list<mixed> Output of every call, in the order of the batch.
     */
    public static function run(string $case, array $batch): array
    {
        return match (self::definition($case)[0]) {
            'attribute-bag-builder' => self::buildAttributeBags($batch),
            'attribute-bag-normalize-key' => self::normalizeKeys($batch),
            'attribute-bag-set-many-replace' => self::setManyAndReplace($batch),
            'attributes-normalize-raw' => self::normalizeRawAttributes($batch),
            'attributes-render' => self::renderAttributes($batch),
            'css-class-add' => self::addClasses($batch),
            'css-class-render' => self::renderClasses($batch),
            'encode-content' => self::encodeContent($batch),
            'encode-value' => self::encodeValues($batch),
            'enum-normalize' => self::normalizeEnums($batch),
            'line-break' => self::normalizeLineBreaks($batch),
            'naming-class-and-arrayable-name' => self::classAndArrayableNames($batch),
            'naming-convert-pattern' => self::convertPatterns($batch),
            'naming-input-name-id' => self::inputNamesAndIds($batch),
            'template-render' => self::renderTemplates($batch),
            'validator-numeric' => self::validateNumbers($batch),
            'validator-one-of-enum' => self::validateOneOfEnum($batch),
            'validator-one-of-enum-reject' => self::rejectOneOfEnum($batch),
            'validator-one-of-reject' => self::rejectOneOf($batch),
            default => self::validateOneOf($batch),
        };
    }

    /**
     * Returns a copy of a batch whose strings no UTF-8 check has seen.
     *
     * Writing a byte back makes a new string instance; assignment, concatenation and `str_repeat()` can return the same
     * instance or keep the mark. Array keys, enums and objects are kept as they are.
     *
     * @param list<mixed> $batch Batch from {@see batch()}.
     *
     * @return list<mixed> Copy with the same values.
     */
    public static function unchecked(array $batch): array
    {
        foreach ($batch as $index => $input) {
            $batch[$index] = self::copyStrings($input);
        }

        return $batch;
    }

    /**
     * Checks that every call of the batch returns the output the case was written for.
     *
     * @param string $case Case name from {@see caseNames()}.
     * @param list<mixed> $batch Batch from {@see batch()}.
     *
     * @throws InvalidArgumentException if the name is unknown.
     * @throws UnexpectedValueException if an output differs from the expected one.
     */
    public static function verify(string $case, array $batch): void
    {
        $expected = self::repeat(array_column(self::pairs($case), 1), self::definition($case)[1]);
        $actual = self::run($case, $batch);

        if ($actual === $expected) {
            return;
        }

        foreach ($expected as $index => $output) {
            $result = $actual[$index] ?? null;

            if ($result !== $output) {
                throw new UnexpectedValueException(
                    sprintf(
                        'Case "%s" call %d must return %s, got %s.',
                        $case,
                        $index,
                        var_export($output, true),
                        var_export($result, true),
                    ),
                );
            }
        }

        throw new UnexpectedValueException(
            sprintf(
                'Case "%s" must return %d outputs, got %d.',
                $case,
                count($expected),
                count($actual),
            ),
        );
    }

    /**
     * Merges classes into attribute arrays, as the class setters of the element packages do.
     *
     * @param list<mixed> $batch Inputs of `css-class-add` cases.
     *
     * @return list<mixed[]> Attribute array after each call.
     */
    private static function addClasses(array $batch): array
    {
        $results = [];

        foreach ($batch as $item) {
            /** @var array{mixed[], mixed[]|string|Stringable|UnitEnum|null, bool} $item */
            [$attributes, $classes, $override] = $item;

            CSSClass::add($attributes, $classes, $override);

            $results[] = $attributes;
        }

        return $results;
    }

    /**
     * Pairs of builder steps, as the attribute setters of the element packages do: prefixed keys, an enum key, a boolean
     * stored as a string, a closure, a read with a default and a removal.
     *
     * @return list<array{mixed, mixed}>
     */
    private static function attributeBagBuilder(): array
    {
        return [
            [
                [
                    'menu-toggle',
                    'Toggle menu',
                    false,
                    'toggleMenu()',
                    static fn(): string|null => null,
                ],
                [
                    [
                        'id' => 'menu-toggle',
                        'aria-label' => 'Toggle menu',
                        'aria-expanded' => 'false',
                        'onclick' => 'toggleMenu()',
                        'hidden' => true,
                    ],
                    'false',
                ],
            ],
            [
                [
                    'user-panel',
                    'User panel',
                    true,
                    'openPanel(event)',
                    static fn(): string => 'Account',
                ],
                [
                    [
                        'id' => 'user-panel',
                        'aria-label' => 'User panel',
                        'aria-expanded' => 'true',
                        'onclick' => 'openPanel(event)',
                        'hidden' => false,
                        'title' => 'Account',
                    ],
                    'true',
                ],
            ],
            [
                [
                    'search-box',
                    'Search',
                    false,
                    'focusSearch()',
                    static fn(): string => 'Search the site',
                ],
                [
                    [
                        'id' => 'search-box',
                        'aria-label' => 'Search',
                        'aria-expanded' => 'false',
                        'onclick' => 'focusSearch()',
                        'hidden' => true,
                        'title' => 'Search the site',
                    ],
                    'false',
                ],
            ],
        ];
    }

    /**
     * Pairs of keys with and without their prefix, from strings, a `Stringable` and an enum.
     *
     * @return list<array{mixed, mixed}>
     */
    private static function attributeBagNormalizeKey(): array
    {
        return [
            [
                ['label', 'aria-'],
                'aria-label',
            ],
            [
                [
                    'aria-label',
                    'aria-',
                ],
                'aria-label',
            ],
            [
                [
                    InputType::HIDDEN,
                    '',
                ],
                'hidden',
            ],
            [
                [
                    self::stringable('toggle'),
                    'data-',
                ],
                'data-toggle',
            ],
            [
                [
                    'click',
                    'on',
                ],
                'onclick',
            ],
            [
                [
                    'onclick',
                    'on',
                ],
                'onclick',
            ],
        ];
    }

    /**
     * Pairs of `setMany()` on an existing bag, with booleans and `null`, followed by `replace()` on a copy.
     *
     * @return list<array{mixed, mixed}>
     */
    private static function attributeBagSetManyReplace(): array
    {
        return [
            [
                [
                    ['class' => 'dropdown'],
                    [
                        'toggle' => 'dropdown',
                        'bs-offset' => '0,8',
                        'auto-close' => true,
                        'remove-me' => null,
                    ],
                    'data-',
                    [
                        'label' => 'Options',
                        'haspopup' => 'menu',
                    ],
                    'aria-',
                ],
                [
                    [
                        'class' => 'dropdown',
                        'data-toggle' => 'dropdown',
                        'data-bs-offset' => '0,8',
                        'data-auto-close' => 'true',
                    ],
                    [
                        'aria-label' => 'Options',
                        'aria-haspopup' => 'menu',
                    ],
                ],
            ],
            [
                [
                    [],
                    [
                        'id' => 'search',
                        'type' => 'search',
                        'required' => true,
                        'data-min' => 3,
                    ],
                    '',
                    [
                        'data-min' => 5,
                        'aria-busy' => false,
                    ],
                    '',
                ],
                [
                    [
                        'id' => 'search',
                        'type' => 'search',
                        'required' => true,
                        'data-min' => 3,
                    ],
                    [
                        'data-min' => 5,
                        'aria-busy' => 'false',
                    ],
                ],
            ],
        ];
    }

    /**
     * Pairs of attribute arrays and their HTML, one array of each kind the attribute renderer handles in sequence.
     *
     * @return list<array{mixed, mixed}>
     */
    private static function attributesBooleanNull(): array
    {
        return [
            [
                [
                    'disabled' => true,
                    'hidden' => false,
                    'required' => true,
                    'title' => null,
                    'value' => '',
                    'readonly' => true,
                    'autofocus' => true,
                ],
                ' readonly disabled required autofocus',
            ],
            [
                [
                    'checked' => static fn(): bool => true,
                    'class' => static fn(): string => 'is-valid',
                    'title' => static fn(): string|null => null,
                    'data-state' => static fn(): string => 'on',
                ],
                ' class="is-valid" checked data-state="on"',
            ],
            [
                [
                    'selected' => false,
                    'multiple' => false,
                    'id' => 'none',
                ],
                ' id="none"',
            ],
            [
                [
                    '' => 'empty',
                    '1invalid' => 'digit',
                    'bad name' => 'space',
                    'ok' => 'kept',
                ],
                ' ok="kept"',
            ],
        ];
    }

    /**
     * Pairs of class arrays with strings, enums and values to encode.
     *
     * @return list<array{mixed, mixed}>
     */
    private static function attributesClassArray(): array
    {
        return [
            [
                [
                    'class' => [
                        'btn',
                        'btn-primary',
                        ButtonSize::LARGE,
                        'active',
                    ],
                    'type' => 'button',
                ],
                ' class="btn btn-primary lg active" type="button"',
            ],
            [
                [
                    'class' => [
                        'card',
                        'shadow-sm',
                        'mb-3',
                        'p-4',
                        'border-0',
                        'rounded-3',
                        'text-bg-light',
                        'h-100',
                    ],
                ],
                ' class="card shadow-sm mb-3 p-4 border-0 rounded-3 text-bg-light h-100"',
            ],
            [
                [
                    'id' => 'cell',
                    'class' => [
                        'col',
                        Alignment::CENTER,
                        HeadingLevel::TWO,
                        'x<y',
                    ],
                ],
                ' class="col CENTER 2 x&lt;y" id="cell"',
            ],
            [
                [
                    'class' => [],
                    'id' => 'empty-class',
                ],
                ' id="empty-class"',
            ],
        ];
    }

    /**
     * Pairs of attribute values given as backed and pure enums.
     *
     * @return list<array{mixed, mixed}>
     */
    private static function attributesEnumValues(): array
    {
        return [
            [
                [
                    'type' => InputType::EMAIL,
                    'name' => 'email',
                    'inputmode' => InputType::EMAIL,
                ],
                ' name="email" type="email" inputmode="email"',
            ],
            [
                [
                    'data-level' => HeadingLevel::THREE,
                    'class' => ButtonSize::SMALL,
                    'role' => 'heading',
                    'aria-level' => HeadingLevel::THREE,
                ],
                ' class="sm" role="heading" data-level="3" aria-level="3"',
            ],
            [
                [
                    'data' => [
                        'align' => Alignment::END,
                        'size' => ButtonSize::MEDIUM,
                    ],
                    'title' => Alignment::START,
                ],
                ' title="START" data-align="END" data-size="md"',
            ],
            [
                [
                    'class' => [
                        ButtonSize::LARGE,
                        Alignment::CENTER,
                    ],
                    'tabindex' => HeadingLevel::ONE,
                ],
                ' class="lg CENTER" tabindex="1"',
            ],
        ];
    }

    /**
     * Pairs of values that need HTML encoding, including existing entities and an invalid UTF-8 byte.
     *
     * @return list<array{mixed, mixed}>
     */
    private static function attributesEscaping(): array
    {
        return [
            [
                [
                    'title' => 'Tom & Jerry say "hi" <3',
                    'alt' => "It's <b>bold</b>",
                    'value' => '&amp; already encoded',
                ],
                ' value="&amp;amp; already encoded" title="Tom &amp; Jerry say &quot;hi&quot; &lt;3"'
                . ' alt="It&apos;s &lt;b&gt;bold&lt;/b&gt;"',
            ],
            [
                [
                    'href' => 'https://example.com/search?q=a+b&lang=en&page=2#results',
                    'onclick' => "alert('x')",
                ],
                ' href="https://example.com/search?q=a+b&amp;lang=en&amp;page=2#results"'
                . ' onclick="alert(&apos;x&apos;)"',
            ],
            [
                [
                    'data-json' => '{"key":"value"}',
                    'placeholder' => "\u{2018}quoted\u{2019} > text",
                ],
                " data-json='{&quot;key&quot;:&quot;value&quot;}' placeholder=\"\u{2018}quoted\u{2019} &gt; text\"",
            ],
            [
                ['title' => "Broken \xC3\x28 byte"],
                " title=\"Broken \u{FFFD}( byte\"",
            ],
        ];
    }

    /**
     * Pairs of four elements with eight flat attributes each, listed against their rendering order.
     *
     * @return list<array{mixed, mixed}>
     */
    private static function attributesFlatEight(): array
    {
        return [
            [
                [
                    'type' => 'text',
                    'name' => 'Contact[subject]',
                    'id' => 'contact-subject',
                    'class' => 'form-control',
                    'value' => 'Order #1042',
                    'placeholder' => 'Subject',
                    'maxlength' => 120,
                    'autocomplete' => 'off',
                ],
                ' class="form-control" id="contact-subject" name="Contact[subject]" type="text" value="Order #1042"'
                . ' maxlength="120" placeholder="Subject" autocomplete="off"',
            ],
            [
                [
                    'href' => '/account/settings',
                    'class' => 'dropdown-item d-flex gap-2',
                    'id' => 'menu-settings',
                    'role' => 'menuitem',
                    'tabindex' => -1,
                    'title' => 'Account settings',
                    'aria-disabled' => 'false',
                    'data-analytics' => 'settings-click',
                ],
                ' class="dropdown-item d-flex gap-2" id="menu-settings" href="/account/settings" title="Account settings"'
                . ' role="menuitem" tabindex="-1" aria-disabled="false" data-analytics="settings-click"',
            ],
            [
                [
                    'src' => '/media/products/lamp-800.webp',
                    'srcset' => '/media/products/lamp-400.webp 400w, /media/products/lamp-800.webp 800w',
                    'sizes' => '(max-width: 600px) 400px, 800px',
                    'alt' => 'Brass desk lamp',
                    'width' => 800,
                    'height' => 600,
                    'loading' => 'lazy',
                    'decoding' => 'async',
                ],
                ' src="/media/products/lamp-800.webp" alt="Brass desk lamp"'
                . ' srcset="/media/products/lamp-400.webp 400w, /media/products/lamp-800.webp 800w" width="800"'
                . ' height="600" sizes="(max-width: 600px) 400px, 800px" loading="lazy" decoding="async"',
            ],
            [
                [
                    'type' => 'submit',
                    'class' => 'btn btn-primary w-100',
                    'id' => 'checkout',
                    'name' => 'action',
                    'value' => 'checkout',
                    'form' => 'cart-form',
                    'disabled' => true,
                    'aria-describedby' => 'checkout-help',
                ],
                ' class="btn btn-primary w-100" id="checkout" name="action" type="submit" value="checkout"'
                . ' form="cart-form" disabled aria-describedby="checkout-help"',
            ],
        ];
    }

    /**
     * Pairs of six elements with four flat attributes each, listed against their rendering order.
     *
     * @return list<array{mixed, mixed}>
     */
    private static function attributesFlatFour(): array
    {
        return [
            [
                [
                    'href' => '/docs/installation',
                    'class' => 'nav-link',
                    'title' => 'Installation',
                    'aria-current' => 'page',
                ],
                ' class="nav-link" href="/docs/installation" title="Installation" aria-current="page"',
            ],
            [
                [
                    'type' => 'email',
                    'name' => 'email',
                    'id' => 'signup-email',
                    'placeholder' => 'you@example.com',
                ],
                ' id="signup-email" name="email" type="email" placeholder="you@example.com"',
            ],
            [
                [
                    'src' => '/img/avatar.png',
                    'alt' => 'User avatar',
                    'width' => 48,
                    'height' => 48,
                ],
                ' src="/img/avatar.png" alt="User avatar" width="48" height="48"',
            ],
            [
                [
                    'class' => 'btn btn-outline-secondary',
                    'type' => 'button',
                    'data-bs-toggle' => 'collapse',
                    'data-bs-target' => '#filters',
                ],
                ' class="btn btn-outline-secondary" type="button" data-bs-toggle="collapse" data-bs-target="#filters"',
            ],
            [
                [
                    'rel' => 'stylesheet',
                    'href' => '/css/app.css?v=3&min=1',
                    'media' => 'screen',
                    'crossorigin' => 'anonymous',
                ],
                ' href="/css/app.css?v=3&amp;min=1" rel="stylesheet" media="screen" crossorigin="anonymous"',
            ],
            [
                [
                    'id' => 'toast',
                    'class' => 'toast align-items-center',
                    'role' => 'status',
                    'aria-live' => 'polite',
                ],
                ' class="toast align-items-center" id="toast" role="status" aria-live="polite"',
            ],
        ];
    }

    /**
     * Pairs of eight elements with a single attribute each: strings, an integer and a boolean.
     *
     * @return list<array{mixed, mixed}>
     */
    private static function attributesFlatOne(): array
    {
        return [
            [
                ['class' => 'container'],
                ' class="container"',
            ],
            [
                ['href' => '/pricing'],
                ' href="/pricing"',
            ],
            [
                ['id' => 'main-content'],
                ' id="main-content"',
            ],
            [
                ['role' => 'navigation'],
                ' role="navigation"',
            ],
            [
                ['data-bs-dismiss' => 'modal'],
                ' data-bs-dismiss="modal"',
            ],
            [
                ['aria-label' => 'Close & return'],
                ' aria-label="Close &amp; return"',
            ],
            [
                ['tabindex' => 0],
                ' tabindex="0"',
            ],
            [
                ['hidden' => true],
                ' hidden',
            ],
        ];
    }

    /**
     * Pairs of one input element with 47 attributes, listed against their rendering order, 4 of them `false`.
     *
     * @return list<array{mixed, mixed}>
     */
    private static function attributesMany(): array
    {
        return [
            [
                [
                    'ng-model' => 'user.name',
                    'data-ng-init' => 'init()',
                    'onclick' => 'track(event)',
                    'aria-describedby' => 'name-help',
                    'style' => 'color: red;',
                    'data-role' => 'field',
                    'media' => 'screen',
                    'as' => 'style',
                    'rel' => 'preload',
                    'cols' => 40,
                    'rows' => 3,
                    'height' => 24,
                    'width' => 320,
                    'maxlength' => 255,
                    'size' => 30,
                    'multiple' => false,
                    'disabled' => false,
                    'readonly' => true,
                    'checked' => false,
                    'selected' => false,
                    'method' => 'post',
                    'action' => '/profile/update',
                    'form' => 'profile-form',
                    'srcset' => 'avatar-2x.png 2x',
                    'tabindex' => 0,
                    'role' => 'textbox',
                    'alt' => 'Name field',
                    'title' => 'Your full name',
                    'for' => 'profile-name',
                    'src' => '/img/field.png',
                    'href' => '/help#name',
                    'value' => 'Ada Lovelace',
                    'http-equiv' => 'refresh',
                    'type' => 'text',
                    'name' => 'Profile[name]',
                    'id' => 'profile-name',
                    'class' => 'form-control form-control-lg',
                    'autocomplete' => 'name',
                    'spellcheck' => 'false',
                    'placeholder' => 'Ada Lovelace',
                    'inputmode' => 'text',
                    'enterkeyhint' => 'next',
                    'pattern' => '[A-Za-z ]+',
                    'minlength' => 2,
                    'dir' => 'ltr',
                    'lang' => 'en',
                    'translate' => 'no',
                ],
                ' class="form-control form-control-lg" id="profile-name" name="Profile[name]" type="text"'
                . ' http-equiv="refresh" value="Ada Lovelace" href="/help#name" src="/img/field.png" for="profile-name"'
                . ' title="Your full name" alt="Name field" role="textbox" tabindex="0" srcset="avatar-2x.png 2x"'
                . ' form="profile-form" action="/profile/update" method="post" readonly size="30" maxlength="255"'
                . ' width="320" height="24" rows="3" cols="40" rel="preload" as="style" media="screen"'
                . " style='color: red;' ng-model=\"user.name\" data-ng-init=\"init()\" onclick=\"track(event)\""
                . ' aria-describedby="name-help" data-role="field" autocomplete="name" spellcheck="false"'
                . ' placeholder="Ada Lovelace" inputmode="text" enterkeyhint="next" pattern=\'[A-Za-z ]+\''
                . ' minlength="2" dir="ltr" lang="en" translate="no"',
            ],
        ];
    }

    /**
     * Pairs of multibyte values in several scripts, and a meta description of about 1.5 KiB.
     *
     * @return list<array{mixed, mixed}>
     */
    private static function attributesMultibyte(): array
    {
        $description = str_repeat('Ünïcödé ✓ ', 100);

        return [
            [
                [
                    'title' => 'Café crème brûlée',
                    'lang' => 'fr',
                ],
                ' title="Café crème brûlée" lang="fr"',
            ],
            [
                [
                    'alt' => '東京タワーの夜景',
                    'lang' => 'ja',
                ],
                ' alt="東京タワーの夜景" lang="ja"',
            ],
            [
                [
                    'aria-label' => 'Отправить форму',
                    'dir' => 'ltr',
                    'placeholder' => 'Введите имя…',
                ],
                ' aria-label="Отправить форму" dir="ltr" placeholder="Введите имя…"',
            ],
            [
                [
                    'title' => 'مرحبا بالعالم',
                    'dir' => 'rtl',
                    'data' => ['emoji' => '🎉 Launch', 'name' => 'Zoë'],
                ],
                ' title="مرحبا بالعالم" data-emoji="🎉 Launch" data-name="Zoë" dir="rtl"',
            ],
            [
                [
                    'content' => $description,
                    'name' => 'description',
                ],
                " name=\"description\" content=\"{$description}\"",
            ],
        ];
    }

    /**
     * Pairs of attribute arrays and their normalized form without encoding, as DOM and SVG integrations use them.
     *
     * @return list<array{mixed, mixed}>
     */
    private static function attributesNormalizeRaw(): array
    {
        return [
            [
                [
                    'class' => ['icon', 'icon-check'],
                    'viewBox' => '0 0 24 24',
                    'fill' => 'none',
                    'stroke-width' => 2,
                    'aria' => ['hidden' => true],
                    'data' => ['name' => 'check & cross'],
                ],
                [
                    'class' => 'icon icon-check',
                    'data-name' => 'check & cross',
                    'aria-hidden' => 'true',
                    'viewBox' => '0 0 24 24',
                    'fill' => 'none',
                    'stroke-width' => '2',
                ],
            ],
            [
                [
                    'style' => ['fill' => 'currentColor', 'opacity' => 0.5],
                    'focusable' => false,
                    'role' => 'img',
                    'hidden' => true,
                    'title' => '<Chart>',
                ],
                [
                    'title' => '<Chart>',
                    'role' => 'img',
                    'style' => 'fill: currentColor; opacity: 0.5;',
                    'hidden' => true,
                ],
            ],
            [
                [
                    'data' => [
                        'series' => [
                            'a' => 1,
                            'b' => 'x/y',
                        ],
                    ],
                    'on' => ['load' => 'init()'],
                ],
                [
                    'data-series' => '{"a":1,"b":"x\/y"}',
                    'onload' => 'init()',
                ],
            ],
        ];
    }

    /**
     * Pairs of SVG elements with flat string attributes and their normalized form without encoding, as SVG integrations
     * build their DOM.
     *
     * @return list<array{mixed, mixed}>
     */
    private static function attributesNormalizeRawStrings(): array
    {
        return [
            [
                [
                    'xmlns' => 'http://www.w3.org/2000/svg',
                    'viewBox' => '0 0 24 24',
                    'width' => '24',
                    'height' => '24',
                    'class' => 'icon icon-search',
                    'role' => 'img',
                ],
                [
                    'class' => 'icon icon-search',
                    'role' => 'img',
                    'width' => '24',
                    'height' => '24',
                    'xmlns' => 'http://www.w3.org/2000/svg',
                    'viewBox' => '0 0 24 24',
                ],
            ],
            [
                [
                    'd' => 'M10 18a8 8 0 1 1 5.3-2l5.4 5.4',
                    'fill' => 'none',
                    'stroke' => 'currentColor',
                    'stroke-width' => '2',
                    'stroke-linecap' => 'round',
                ],
                [
                    'd' => 'M10 18a8 8 0 1 1 5.3-2l5.4 5.4',
                    'fill' => 'none',
                    'stroke' => 'currentColor',
                    'stroke-width' => '2',
                    'stroke-linecap' => 'round',
                ],
            ],
            [
                [
                    'x' => '50%',
                    'y' => '50%',
                    'text-anchor' => 'middle',
                    'font-family' => 'Inter, "Segoe UI", sans-serif',
                    'title' => 'Revenue < target & falling',
                ],
                [
                    'title' => 'Revenue < target & falling',
                    'x' => '50%',
                    'y' => '50%',
                    'text-anchor' => 'middle',
                    'font-family' => 'Inter, "Segoe UI", sans-serif',
                ],
            ],
            [
                [
                    'href' => '#icon-close',
                    'id' => 'close-icon',
                    'transform' => 'translate(4 4) scale(0.5)',
                    'aria-label' => 'Close',
                ],
                [
                    'id' => 'close-icon',
                    'href' => '#icon-close',
                    'transform' => 'translate(4 4) scale(0.5)',
                    'aria-label' => 'Close',
                ],
            ],
        ];
    }

    /**
     * Pairs of 1,000 attribute arrays of five typical shapes, each with its own values: a page worth of tags.
     *
     * @return list<array{mixed, mixed}>
     */
    private static function attributesPage(): array
    {
        $pairs = [];

        for ($index = 0; $index < 1_000; ++$index) {
            $row = intdiv($index, 10);

            $col = $index % 10;
            $disabled = $index % 2 === 0;

            $pairs[] = match ($index % 5) {
                0 => [
                    [
                        'href' => "/catalog/item-{$index}",
                        'class' => 'list-group-item list-group-item-action',
                        'title' => "Item {$index}",
                        'data-id' => $index,
                    ],
                    " class=\"list-group-item list-group-item-action\" href=\"/catalog/item-{$index}\""
                    . " title=\"Item {$index}\" data-id=\"{$index}\"",
                ],
                1 => [
                    [
                        'type' => 'text',
                        'id' => "field-{$index}",
                        'name' => "Form[field{$index}]",
                        'value' => "Value {$index}",
                        'required' => true,
                        'class' => 'form-control',
                    ],
                    " class=\"form-control\" id=\"field-{$index}\" name=\"Form[field{$index}]\" type=\"text\""
                    . " value=\"Value {$index}\" required",
                ],
                2 => [
                    [
                        'class' => ['cell', "col-{$col}"],
                        'data' => ['row' => $row, 'col' => $col],
                    ],
                    " class=\"cell col-{$col}\" data-row=\"{$row}\" data-col=\"{$col}\"",
                ],
                3 => [
                    [
                        'src' => "/media/thumb-{$index}.webp",
                        'alt' => "Thumbnail {$index} & caption",
                        'width' => 160,
                        'height' => 90,
                        'loading' => 'lazy',
                    ],
                    " src=\"/media/thumb-{$index}.webp\" alt=\"Thumbnail {$index} &amp; caption\" width=\"160\""
                    . ' height="90" loading="lazy"',
                ],
                default => [
                    [
                        'type' => 'button',
                        'class' => 'btn btn-outline-secondary btn-sm',
                        'aria-label' => "Remove item {$index}",
                        'disabled' => $disabled,
                    ],
                    ' class="btn btn-outline-secondary btn-sm" type="button"' . ($disabled ? ' disabled' : '')
                    . " aria-label=\"Remove item {$index}\"",
                ],
            };
        }

        return $pairs;
    }

    /**
     * Pairs of 1,000 attribute arrays of the five shapes of {@see attributesPage()}, with Tailwind-style class lists of
     * 6 to 15 utility classes.
     *
     * @return list<array{mixed, mixed}>
     */
    private static function attributesPageTailwind(): array
    {
        $link = 'block rounded-md px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50 hover:text-gray-900';
        $input = 'block w-full rounded-md border-0 py-1.5 text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300'
            . ' placeholder:text-gray-400 focus:ring-2 focus:ring-inset focus:ring-indigo-600 sm:text-sm/6';
        $image = 'size-24 flex-none rounded-lg bg-gray-100 object-cover object-center';
        $button = 'inline-flex items-center gap-x-1.5 rounded-md bg-indigo-600 px-2.5 py-1.5 text-sm font-semibold'
            . ' text-white shadow-sm hover:bg-indigo-500 focus-visible:outline-2 focus-visible:outline-offset-2';
        $pairs = [];

        for ($index = 0; $index < 1_000; ++$index) {
            $row = intdiv($index, 10);

            $col = $index % 10;
            $disabled = $index % 2 === 0;

            $pairs[] = match ($index % 5) {
                0 => [
                    [
                        'href' => "/catalog/item-{$index}",
                        'class' => $link,
                        'title' => "Item {$index}",
                        'data-id' => $index,
                    ],
                    " class=\"{$link}\" href=\"/catalog/item-{$index}\" title=\"Item {$index}\" data-id=\"{$index}\"",
                ],
                1 => [
                    [
                        'type' => 'text',
                        'id' => "field-{$index}",
                        'name' => "Form[field{$index}]",
                        'value' => "Value {$index}",
                        'required' => true,
                        'class' => $input,
                    ],
                    " class=\"{$input}\" id=\"field-{$index}\" name=\"Form[field{$index}]\" type=\"text\""
                    . " value=\"Value {$index}\" required",
                ],
                2 => [
                    [
                        'class' => ['px-3', 'py-4', 'text-sm', 'whitespace-nowrap', 'text-gray-500', "col-start-{$col}"],
                        'data' => ['row' => $row, 'col' => $col],
                    ],
                    " class=\"px-3 py-4 text-sm whitespace-nowrap text-gray-500 col-start-{$col}\" data-row=\"{$row}\""
                    . " data-col=\"{$col}\"",
                ],
                3 => [
                    [
                        'src' => "/media/thumb-{$index}.webp",
                        'alt' => "Thumbnail {$index} & caption",
                        'class' => $image,
                        'width' => 96,
                        'height' => 96,
                        'loading' => 'lazy',
                    ],
                    " class=\"{$image}\" src=\"/media/thumb-{$index}.webp\" alt=\"Thumbnail {$index} &amp; caption\""
                    . ' width="96" height="96" loading="lazy"',
                ],
                default => [
                    [
                        'type' => 'button',
                        'class' => $button,
                        'aria-label' => "Remove item {$index}",
                        'disabled' => $disabled,
                    ],
                    " class=\"{$button}\" type=\"button\"" . ($disabled ? ' disabled' : '')
                    . " aria-label=\"Remove item {$index}\"",
                ],
            };
        }

        return $pairs;
    }

    /**
     * Pairs of `data`, `aria`, `on`, `data-ng` and `ng` arrays, which expand into prefixed attributes and JSON values.
     *
     * @return list<array{mixed, mixed}>
     */
    private static function attributesPrefixedArrays(): array
    {
        return [
            [
                [
                    'data' => [
                        'id' => 42,
                        'action' => 'remove',
                        'confirm' => 'Delete this item?',
                        'payload' => ['ids' => [1, 2, 3], 'force' => true],
                        'flag' => false,
                        'skip' => null,
                    ],
                ],
                ' data-id="42" data-action="remove" data-confirm="Delete this item?"'
                . " data-payload='{\"ids\":[1,2,3],\"force\":true}' data-flag=\"false\"",
            ],
            [
                [
                    'aria' => [
                        'label' => 'Close',
                        'hidden' => true,
                        'expanded' => false,
                        'controls' => 'menu',
                    ],
                    'type' => 'button',
                    'class' => 'btn-close',
                ],
                ' class="btn-close" type="button" aria-label="Close" aria-hidden="true" aria-expanded="false"'
                . ' aria-controls="menu"',
            ],
            [
                [
                    'on' => [
                        'click' => 'toggle(this)',
                        'onchange' => 'save()',
                    ],
                    'id' => 'switch',
                ],
                ' id="switch" onclick="toggle(this)" onchange="save()"',
            ],
            [
                [
                    'data-ng' => ['bind' => 'title'],
                    'ng' => [
                        'if' => 'visible',
                        'class' => ['a' => true],
                    ],
                ],
                " data-ng-bind=\"title\" ng-if=\"visible\" ng-class='{\"a\":true}'",
            ],
            [
                [
                    'data' => [
                        'tooltip' => 'Save & close',
                        'options' => [
                            'placement' => 'top',
                            'html' => '<b>Bold</b>',
                        ],
                    ],
                ],
                ' data-tooltip="Save &amp; close" data-options=\'{"placement":"top",'
                . '"html":"\\u0026lt;b\\u0026gt;Bold\\u0026lt;\/b\\u0026gt;"}\'',
            ],
        ];
    }

    /**
     * Pairs of `style` arrays with strings, numbers, nulls, values to encode and a nested array.
     *
     * @return list<array{mixed, mixed}>
     */
    private static function attributesStyleArray(): array
    {
        return [
            [
                [
                    'style' => [
                        'color' => 'red',
                        'font-size' => '14px',
                        'margin' => 0,
                        'line-height' => 1.5,
                        'display' => null,
                    ],
                ],
                " style='color: red; font-size: 14px; margin: 0; line-height: 1.5;'",
            ],
            [
                [
                    'style' => [
                        'background-image' => 'url("/img/hero.jpg")',
                        'grid-template-columns' => 'repeat(3, minmax(0, 1fr))',
                        '--accent' => '#0d6efd',
                        'width' => '',
                    ],
                    'class' => 'hero',
                ],
                " class=\"hero\" style='background-image: url(&quot;/img/hero.jpg&quot;);"
                . " grid-template-columns: repeat(3, minmax(0, 1fr)); --accent: #0d6efd;'",
            ],
            [
                ['style' => 'display: none;'],
                " style='display: none;'",
            ],
            [
                ['style' => ['transition' => ['opacity', '0.3s']]],
                " style='transition: [\"opacity\",\"0.3s\"];'",
            ],
        ];
    }

    /**
     * Pairs of SVG `path` attributes, without a rendering priority except `class` and `id`, with numbers and a path of
     * about 0.5 KiB.
     *
     * @return list<array{mixed, mixed}>
     */
    private static function attributesSvgPath(): array
    {
        $line = 'M0 80' . str_repeat(' l12-16 12 6 12-10', 30);

        return [
            [
                [
                    'd' => 'M5 12h14M12 5l7 7-7 7',
                    'fill' => 'none',
                    'stroke' => 'currentColor',
                    'stroke-width' => '2',
                    'stroke-linecap' => 'round',
                    'stroke-linejoin' => 'round',
                ],
                ' d="M5 12h14M12 5l7 7-7 7" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"'
                . ' stroke-linejoin="round"',
            ],
            [
                [
                    'class' => 'icon-path',
                    'd' => 'M3.172 5.172a4 4 0 0 1 5.656 0L10 6.343l1.172-1.171a4 4 0 1 1 5.656 5.656L10 17.657'
                        . 'l-6.828-6.829a4 4 0 0 1 0-5.656z',
                    'fill-rule' => 'evenodd',
                    'clip-rule' => 'evenodd',
                ],
                ' class="icon-path" d="M3.172 5.172a4 4 0 0 1 5.656 0L10 6.343l1.172-1.171a4 4 0 1 1 5.656 5.656'
                . 'L10 17.657l-6.828-6.829a4 4 0 0 1 0-5.656z" fill-rule="evenodd" clip-rule="evenodd"',
            ],
            [
                [
                    'd' => 'M3 3h18v18H3z',
                    'fill' => '#f8fafc',
                    'stroke' => '#0f172a',
                    'stroke-width' => 1.5,
                    'stroke-dasharray' => '4 2',
                    'opacity' => 0.8,
                ],
                ' d="M3 3h18v18H3z" fill="#f8fafc" stroke="#0f172a" stroke-width="1.5" stroke-dasharray="4 2"'
                . ' opacity="0.8"',
            ],
            [
                [
                    'id' => 'chart-line',
                    'd' => $line,
                    'fill' => 'none',
                    'stroke' => 'url(#gradient)',
                    'vector-effect' => 'non-scaling-stroke',
                ],
                " id=\"chart-line\" d=\"{$line}\" fill=\"none\" stroke=\"url(#gradient)\""
                . ' vector-effect="non-scaling-stroke"',
            ],
        ];
    }

    /**
     * Pairs of the attribute arrays of eight common elements, with keys already flattened by the attribute bags.
     *
     * @return list<array{mixed, mixed}>
     */
    private static function attributesTypicalTags(): array
    {
        return [
            [
                [
                    'type' => 'submit',
                    'class' => 'btn btn-primary',
                    'id' => 'save-button',
                    'disabled' => true,
                ],
                ' class="btn btn-primary" id="save-button" type="submit" disabled',
            ],
            [
                [
                    'href' => '/docs/getting-started?page=2&sort=asc',
                    'class' => 'nav-link active',
                    'aria-current' => 'page',
                    'title' => 'Getting started',
                ],
                ' class="nav-link active" href="/docs/getting-started?page=2&amp;sort=asc" title="Getting started"'
                . ' aria-current="page"',
            ],
            [
                [
                    'name' => 'LoginForm[username]',
                    'id' => 'loginform-username',
                    'type' => 'text',
                    'value' => '',
                    'placeholder' => 'Username',
                    'required' => true,
                    'maxlength' => 64,
                    'autocomplete' => 'username',
                ],
                ' id="loginform-username" name="LoginForm[username]" type="text" maxlength="64"'
                . ' placeholder="Username" required autocomplete="username"',
            ],
            [
                [
                    'type' => 'checkbox',
                    'name' => 'remember',
                    'value' => '1',
                    'checked' => true,
                    'id' => 'remember-me',
                    'class' => 'form-check-input',
                ],
                ' class="form-check-input" id="remember-me" name="remember" type="checkbox" value="1" checked',
            ],
            [
                [
                    'src' => '/assets/logo.svg',
                    'alt' => 'Company logo',
                    'width' => 120,
                    'height' => 40,
                    'loading' => 'lazy',
                ],
                ' src="/assets/logo.svg" alt="Company logo" width="120" height="40" loading="lazy"',
            ],
            [
                [
                    'for' => 'loginform-username',
                    'class' => 'form-label',
                ],
                ' class="form-label" for="loginform-username"',
            ],
            [
                [
                    'class' => 'modal fade',
                    'id' => 'confirm-dialog',
                    'tabindex' => -1,
                    'role' => 'dialog',
                    'aria-labelledby' => 'confirm-dialog-title',
                    'aria-hidden' => 'true',
                    'data-bs-backdrop' => 'static',
                ],
                ' class="modal fade" id="confirm-dialog" role="dialog" tabindex="-1"'
                . ' aria-labelledby="confirm-dialog-title" aria-hidden="true" data-bs-backdrop="static"',
            ],
            [
                [
                    'name' => 'viewport',
                    'content' => 'width=device-width, initial-scale=1',
                ],
                ' name="viewport" content="width=device-width, initial-scale=1"',
            ],
        ];
    }

    /**
     * Runs the attribute setter steps of {@see attributeBagBuilder()} on an empty bag.
     *
     * @param list<mixed> $batch Inputs of `attribute-bag-builder` cases.
     *
     * @return list<array{mixed[], mixed}> Bag and value read back after each sequence.
     */
    private static function buildAttributeBags(array $batch): array
    {
        $results = [];

        foreach ($batch as $item) {
            /** @var array{string, string, bool, string, Closure(): (string|null)} $item */
            [$id, $label, $expanded, $handler, $title] = $item;

            $bag = [];

            AttributeBag::set($bag, 'id', $id);
            AttributeBag::set($bag, 'label', $label, 'aria-');
            AttributeBag::set($bag, 'expanded', $expanded, 'aria-');
            AttributeBag::set($bag, 'toggle', 'collapse', 'data-');
            AttributeBag::set($bag, 'click', $handler, 'on');
            AttributeBag::set($bag, InputType::HIDDEN, $expanded === false);
            AttributeBag::set($bag, 'title', $title);

            $state = AttributeBag::get($bag, 'expanded', 'false', 'aria-');

            AttributeBag::remove($bag, 'toggle', 'data-');

            $results[] = [$bag, $state];
        }

        return $results;
    }

    /**
     * Shortens class names and makes property names arrayable.
     *
     * @param list<mixed> $batch Inputs of `naming-class-and-arrayable-name` cases.
     *
     * @return list<array{string, string}> Short class name and arrayable name of each call.
     */
    private static function classAndArrayableNames(array $batch): array
    {
        $results = [];

        foreach ($batch as $item) {
            /** @var array{string, bool, bool, string} $item */
            [$class, $suffix, $lowercase, $name] = $item;

            $results[] = [
                Naming::getShortNameClass($class, $suffix, $lowercase),
                Naming::generateArrayableName($name),
            ];
        }

        return $results;
    }

    /**
     * Converts regular expression literals to HTML `pattern` values.
     *
     * @param list<mixed> $batch Inputs of `naming-convert-pattern` cases.
     *
     * @return list<string> Pattern of each call.
     */
    private static function convertPatterns(array $batch): array
    {
        $results = [];

        foreach ($batch as $item) {
            /** @var array{string, string|null} $item */
            [$regexp, $delimiter] = $item;

            $results[] = Naming::convertToPattern($regexp, $delimiter);
        }

        return $results;
    }

    /**
     * Copies every non-empty string of a value, in nested arrays too, without making references.
     */
    private static function copyStrings(mixed $value): mixed
    {
        if (is_string($value) && $value !== '') {
            $copy = $value;
            $copy[0] = $value[0];

            return $copy;
        }

        if (is_array($value)) {
            foreach ($value as $key => $item) {
                $value[$key] = self::copyStrings($item);
            }
        }

        return $value;
    }

    /**
     * Pairs of class arrays with strings, enums, a `Stringable` and values the class name pattern rejects.
     *
     * @return list<array{mixed, mixed}>
     */
    private static function cssClassAddArray(): array
    {
        return [
            [
                [
                    [
                        'class' => [
                            'btn',
                            'btn-sm',
                        ],
                    ],
                    [
                        'btn',
                        ButtonSize::LARGE,
                        Alignment::CENTER,
                        HeadingLevel::ONE,
                        null,
                        42,
                        'with space',
                        'active',
                    ],
                    false,
                ],
                ['class' => 'btn btn-sm lg CENTER active'],
            ],
            [
                [
                    ['class' => ButtonSize::SMALL],
                    [
                        ButtonSize::SMALL,
                        'mx-auto',
                    ],
                    false,
                ],
                ['class' => 'sm mx-auto'],
            ],
            [
                [
                    ['class' => self::stringable('existing stringable')],
                    ['extra'],
                    false,
                ],
                ['class' => 'existing stringable extra'],
            ],
            [
                [
                    ['class' => 123],
                    ['d-flex'],
                    false,
                ],
                ['class' => 'd-flex'],
            ],
            [
                [
                    ['class' => ['a', 'b']],
                    ['c', ButtonSize::MEDIUM],
                    true,
                ],
                ['class' => 'c md'],
            ],
        ];
    }

    /**
     * Pairs of utility class strings that need whitespace splitting and per-class validation: repeated spaces, tabs,
     * line breaks, names the class name pattern rejects and multibyte names.
     *
     * @return list<array{mixed, mixed}>
     */
    private static function cssClassAddFallback(): array
    {
        return [
            [
                [
                    [],
                    "flex  items-center\tgap-2 px-4 py-2 text-sm",
                    false,
                ],
                ['class' => 'flex items-center gap-2 px-4 py-2 text-sm'],
            ],
            [
                [
                    ['class' => 'card'],
                    '[&>*]:p-4 !font-bold rounded-lg shadow-md hover:shadow-lg transition',
                    false,
                ],
                ['class' => 'card rounded-lg shadow-md hover:shadow-lg transition'],
            ],
            [
                [
                    [],
                    "\n  container mx-auto max-w-7xl px-4 sm:px-6 lg:px-8\n",
                    false,
                ],
                ['class' => 'container mx-auto max-w-7xl px-4 sm:px-6 lg:px-8'],
            ],
            [
                [
                    ['class' => 'btn'],
                    'btn-primary btn-lg w-[calc(100%-2rem)] *:p-2 text-<danger> mt-3',
                    false,
                ],
                ['class' => 'btn btn-primary btn-lg w-[calc(100%-2rem)] mt-3'],
            ],
            [
                [
                    [],
                    'menü-item is-active größe-lg',
                    false,
                ],
                ['class' => 'menü-item is-active größe-lg'],
            ],
        ];
    }

    /**
     * Pairs of space-separated class strings merged into existing classes, with duplicates, invalid tokens, multibyte
     * names and overrides.
     *
     * @return list<array{mixed, mixed}>
     */
    private static function cssClassAddString(): array
    {
        return [
            [
                [
                    ['class' => 'btn'],
                    'btn-primary btn-lg',
                    false,
                ],
                ['class' => 'btn btn-primary btn-lg'],
            ],
            [
                [
                    ['class' => 'form-check-label'],
                    'form-check-label is-invalid',
                    false,
                ],
                ['class' => 'form-check-label is-invalid'],
            ],
            [
                [
                    [],
                    'nav-link   active ',
                    false,
                ],
                ['class' => 'nav-link active'],
            ],
            [
                [
                    ['id' => 'x', 'class' => 'a b'],
                    '',
                    false,
                ],
                [
                    'id' => 'x',
                    'class' => 'a b',
                ],
            ],
            [
                [
                    ['class' => 'card'],
                    'card-body text-<danger> bad;name ok',
                    false,
                ],
                ['class' => 'card card-body ok'],
            ],
            [
                [
                    ['class' => 'col'],
                    'col-md-6 colonne-été',
                    false,
                ],
                ['class' => 'col col-md-6 colonne-été'],
            ],
            [
                [
                    ['class' => 'old classes here'],
                    'btn btn-danger',
                    true,
                ],
                ['class' => 'btn btn-danger'],
            ],
        ];
    }

    /**
     * Pairs of Tailwind-style lists of 7 to 12 utility classes, separated by single spaces, merged into existing classes
     * with duplicates, variants, arbitrary values and an override.
     *
     * @return list<array{mixed, mixed}>
     */
    private static function cssClassAddTailwind(): array
    {
        return [
            [
                [
                    [],
                    'flex items-center justify-between gap-2 rounded-lg px-3 py-2 text-sm font-medium',
                    false,
                ],
                ['class' => 'flex items-center justify-between gap-2 rounded-lg px-3 py-2 text-sm font-medium'],
            ],
            [
                [
                    ['class' => 'card'],
                    'w-full md:w-1/2 shadow-sm border border-gray-200 hover:bg-gray-50 focus:outline-none focus:ring-2'
                    . ' focus:ring-blue-500',
                    false,
                ],
                [
                    'class' => 'card w-full md:w-1/2 shadow-sm border border-gray-200 hover:bg-gray-50'
                    . ' focus:outline-none focus:ring-2 focus:ring-blue-500',
                ],
            ],
            [
                [
                    [],
                    'grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3 p-[18px] bg-[#f8fafc]',
                    false,
                ],
                ['class' => 'grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3 p-[18px] bg-[#f8fafc]'],
            ],
            [
                [
                    ['class' => 'text-sm font-medium'],
                    'inline-flex items-center rounded-md px-2.5 py-0.5 text-sm font-medium text-gray-700'
                    . ' dark:text-gray-200 ring-1 ring-inset ring-gray-500/10',
                    false,
                ],
                [
                    'class' => 'text-sm font-medium inline-flex items-center rounded-md px-2.5 py-0.5 text-gray-700'
                    . ' dark:text-gray-200 ring-1 ring-inset ring-gray-500/10',
                ],
            ],
            [
                [
                    ['class' => 'btn'],
                    'absolute inset-0 -z-10 h-full w-full bg-white'
                    . ' [mask-image:radial-gradient(100%_100%_at_top_right,white,transparent)]',
                    true,
                ],
                [
                    'class' => 'absolute inset-0 -z-10 h-full w-full bg-white'
                    . ' [mask-image:radial-gradient(100%_100%_at_top_right,white,transparent)]',
                ],
            ],
            [
                [
                    [
                        'id'
                        => 'menu',
                        'class' => 'relative',
                    ],
                    'hidden group-hover:block data-[state=open]:block peer-checked:bg-blue-600 aria-expanded:rotate-180'
                    . ' transition-transform duration-200 ease-out',
                    false,
                ],
                [
                    'id' => 'menu',
                    'class' => 'relative hidden group-hover:block data-[state=open]:block peer-checked:bg-blue-600'
                    . ' aria-expanded:rotate-180 transition-transform duration-200 ease-out',
                ],
            ],
        ];
    }

    /**
     * Pairs of class values validated against allow-lists of enums and scalars, and rendered with a format.
     *
     * @return list<array{mixed, mixed}>
     */
    private static function cssClassRender(): array
    {
        return [
            [
                [
                    ButtonSize::LARGE,
                    'btn-%s',
                    ButtonSize::cases(),
                ],
                'btn-lg',
            ],
            [
                [
                    'md',
                    'btn-%s',
                    ButtonSize::cases(),
                ],
                'btn-md',
            ],
            [
                [
                    Alignment::END,
                    'text-%s',
                    Alignment::cases(),
                ],
                'text-END',
            ],
            [
                [
                    'email',
                    'input-%s',
                    InputType::cases(),
                ],
                'input-email',
            ],
            [
                [
                    '',
                    'btn-%s',
                    [
                        'sm',
                        'lg',
                    ],
                ],
                'btn-',
            ],
        ];
    }

    /**
     * Returns the operation and the number of repetitions of a case.
     *
     * @throws InvalidArgumentException if the name is unknown.
     *
     * @return array{string, int}
     */
    private static function definition(string $case): array
    {
        return self::CASES[$case] ?? throw new InvalidArgumentException(sprintf('Unknown case "%s".', $case));
    }

    /**
     * Encodes HTML content.
     *
     * @param list<mixed> $batch Inputs of `encode-content` cases.
     *
     * @return list<string> Encoded content of each call.
     */
    private static function encodeContent(array $batch): array
    {
        $results = [];

        foreach ($batch as $item) {
            /** @var array{string|Stringable, bool} $item */
            [$content, $doubleEncode] = $item;

            $results[] = Encode::content($content, $doubleEncode);
        }

        return $results;
    }

    /**
     * Pairs of two documents of about 17 KiB, one with markup, entities and multibyte text, one of plain ASCII.
     *
     * @return list<array{mixed, mixed}>
     */
    private static function encodeContentLong(): array
    {
        $article = str_repeat("<p>Résumé & \"quotes\" — 東京 <em>emphasis</em> > text</p>\n", 240);
        $plain = str_repeat('The quick brown fox jumps over the lazy dog. ', 380);

        return [
            [
                [
                    $article,
                    true,
                ],
                str_repeat(
                    "&lt;p&gt;Résumé &amp; \"quotes\" — 東京 &lt;em&gt;emphasis&lt;/em&gt; &gt; text&lt;/p&gt;\n",
                    240,
                ),
            ],
            [
                [
                    $plain,
                    true,
                ],
                $plain,
            ],
        ];
    }

    /**
     * Pairs of short labels and messages, plain and with characters to encode, with and without double encoding.
     *
     * @return list<array{mixed, mixed}>
     */
    private static function encodeContentShort(): array
    {
        return [
            [
                [
                    'Save changes',
                    true,
                ],
                'Save changes',
            ],
            [
                [
                    'Terms & Conditions',
                    true,
                ],
                'Terms &amp; Conditions',
            ],
            [
                [
                    '<script>alert("x")</script>',
                    true,
                ],
                '&lt;script&gt;alert("x")&lt;/script&gt;',
            ],
            [
                [
                    'Price < 100 & > 50',
                    true,
                ],
                'Price &lt; 100 &amp; &gt; 50',
            ],
            [
                [
                    'Already &amp; encoded',
                    false,
                ],
                'Already &amp; encoded',
            ],
            [
                [
                    'Already &amp; encoded',
                    true,
                ],
                'Already &amp;amp; encoded',
            ],
            [
                [
                    self::stringable('Read more »'),
                    true,
                ],
                'Read more »',
            ],
        ];
    }

    /**
     * Pairs of multibyte attribute values in several scripts, and one with an invalid UTF-8 byte.
     *
     * @return list<array{mixed, mixed}>
     */
    private static function encodeValueMultibyte(): array
    {
        return [
            [
                [
                    'Grüße aus München',
                    true,
                ],
                'Grüße aus München',
            ],
            [
                [
                    'Ελληνικά & λατινικά',
                    true,
                ],
                'Ελληνικά &amp; λατινικά',
            ],
            [
                [
                    '日本語のテキスト "引用"',
                    true,
                ],
                '日本語のテキスト &quot;引用&quot;',
            ],
            [
                [
                    '🚀 Launch <now>',
                    true,
                ],
                '🚀 Launch &lt;now&gt;',
            ],
            [
                [
                    "Invalid \xFF byte",
                    true,
                ],
                "Invalid \u{FFFD} byte",
            ],
        ];
    }

    /**
     * Encodes HTML attribute values.
     *
     * @param list<mixed> $batch Inputs of `encode-value` cases.
     *
     * @return list<string> Encoded value of each call.
     */
    private static function encodeValues(array $batch): array
    {
        $results = [];

        foreach ($batch as $item) {
            /** @var array{float|int|string|Stringable|null, bool} $item */
            [$value, $doubleEncode] = $item;

            $results[] = Encode::value($value, $doubleEncode);
        }

        return $results;
    }

    /**
     * Pairs of attribute values of every accepted type, plain and with characters to encode.
     *
     * @return list<array{mixed, mixed}>
     */
    private static function encodeValueShort(): array
    {
        return [
            [
                ['primary', true],
                'primary',
            ],
            [
                [
                    'He said "yes" & left',
                    true,
                ],
                'He said &quot;yes&quot; &amp; left',
            ],
            [
                [
                    "O'Reilly <Media>",
                    true,
                ],
                'O&apos;Reilly &lt;Media&gt;',
            ],
            [
                [
                    42,
                    true,
                ],
                '42',
            ],
            [
                [
                    3.75,
                    true,
                ],
                '3.75',
            ],
            [
                [
                    null,
                    true,
                ],
                '',
            ],
            [
                [
                    self::stringable('a&b'),
                    true,
                ],
                'a&amp;b',
            ],
            [
                [
                    '&quot;kept&quot;',
                    false,
                ],
                '&quot;kept&quot;',
            ],
        ];
    }

    /**
     * Pairs of value lists of every kind {@see Enum} normalizes, and the 22 cases of an allow-list enum.
     *
     * @return list<array{mixed, mixed}>
     */
    private static function enumNormalize(): array
    {
        $types = [
            'button',
            'checkbox',
            'color',
            'date',
            'datetime-local',
            'email',
            'file',
            'hidden',
            'image',
            'month',
            'number',
            'password',
            'radio',
            'range',
            'reset',
            'search',
            'submit',
            'tel',
            'text',
            'time',
            'url',
            'week',
        ];

        return [
            [
                [
                    ButtonSize::SMALL,
                    HeadingLevel::TWO,
                    Alignment::START,
                    self::stringable('label'),
                    'text',
                    7,
                    2.5,
                    true,
                    false,
                    null,
                    ['nested'],
                ],
                [
                    [
                        'sm', 2,
                        'START',
                        'label',
                        'text',
                        7,
                        2.5,
                        true,
                        false,
                        null,
                        ['nested'],
                    ],
                    [
                        'sm',
                        '2',
                        'START',
                        'label',
                        'text',
                        '7',
                        '2.5',
                        'true',
                        'false',
                        'null',
                        'Array',
                    ],
                ],
            ],
            [
                InputType::cases(),
                [
                    $types,
                    $types,
                ],
            ],
        ];
    }

    /**
     * Generates input names and ids from a form model and a property.
     *
     * @param list<mixed> $batch Inputs of `naming-input-name-id` cases.
     *
     * @return list<array{string, string}> Input name and id of each call.
     */
    private static function inputNamesAndIds(array $batch): array
    {
        $results = [];

        foreach ($batch as $item) {
            /** @var array{string, string, bool, string} $item */
            [$formModel, $property, $arrayable, $idProperty] = $item;

            // The id call gets its own property string: sharing one would skip its UTF-8 check.
            $results[] = [
                Naming::generateInputName($formModel, $property, $arrayable),
                Naming::generateInputId($formModel, $idProperty),
            ];
        }

        return $results;
    }

    /**
     * Pairs of text with invalid UTF-8 bytes, which takes the fallback without the `u` modifier.
     *
     * @return list<array{mixed, mixed}>
     */
    private static function lineBreakInvalidUtf8(): array
    {
        return [
            [
                "Bad \xC3 byte\n\n\nNext\r\n\r\nEnd",
                "Bad \xC3 byte\nNext\nEnd",
            ],
            [
                "\xFF\xFE\n\n",
                "\xFF\xFE\n",
            ],
        ];
    }

    /**
     * Pairs of text with repeated `\n`, `\r\n`, `\r` and `U+2028` line breaks, multibyte text, `null` and `''`.
     *
     * @return list<array{mixed, mixed}>
     */
    private static function lineBreakText(): array
    {
        return [
            [
                "First paragraph.\n\n\nSecond paragraph.\nSame paragraph.\r\n\r\nThird.",
                "First paragraph.\nSecond paragraph.\nSame paragraph.\nThird.",
            ],
            [
                "Überschrift\n\n\nÄnderungen — 変更\r\r\rSchluss",
                "Überschrift\nÄnderungen — 変更\nSchluss",
            ],
            [
                "Line\u{2028}\u{2028}Next",
                "Line\nNext",
            ],
            [
                'No line breaks at all, just a sentence.',
                'No line breaks at all, just a sentence.',
            ],
            [
                null,
                '',
            ],
            [
                '',
                '',
            ],
        ];
    }

    /**
     * Pairs of the class names, the arrayable names and the regular expression literals of the naming helpers.
     *
     * @return list<array{mixed, mixed}>
     */
    private static function namingClassAndArrayableName(): array
    {
        return [
            [
                [
                    Attributes::class,
                    true,
                    false,
                    'tags',
                ],
                [
                    'Attributes::class',
                    'tags[]',
                ],
            ],
            [
                [
                    'App\Widget\DatePicker',
                    false,
                    true,
                    'files[]',
                ],
                [
                    'datepicker',
                    'files[]',
                ],
            ],
            [
                [
                    'Stdlib',
                    false,
                    false,
                    'roles',
                ],
                [
                    'Stdlib',
                    'roles[]',
                ],
            ],
        ];
    }

    /**
     * Pairs of regular expression literals with several delimiters, flags and `\x` escapes.
     *
     * @return list<array{mixed, mixed}>
     */
    private static function namingConvertPattern(): array
    {
        return [
            [
                [
                    '/^[a-z0-9_-]{3,16}$/',
                    null,
                ],
                '^[a-z0-9_-]{3,16}$',
            ],
            [
                [
                    '/^[\x{4e00}-\x{9fa5}]+$/u',
                    null,
                ],
                '^[\\u4e00-\\u9fa5]+$',
            ],
            [
                [
                    '#^\d{4}-\d{2}-\d{2}$#',
                    null,
                ],
                '^\d{4}-\d{2}-\d{2}$',
            ],
            [
                [
                    '~^https?://[^\s/$.?#].[^\s]*$~i',
                    '~',
                ],
                '^https?://[^\s/$.?#].[^\s]*$',
            ],
            [
                [
                    '/\xA9 \x41BC/',
                    null,
                ],
                '\\uA9 \\u41BC',
            ],
        ];
    }

    /**
     * Pairs of form models and properties: plain, tabular, nested, arrayable, without a form model and multibyte.
     *
     * @return list<array{mixed, mixed}>
     */
    private static function namingInputNameId(): array
    {
        return [
            [
                [
                    'LoginForm',
                    'username',
                    false,
                    'username',
                ],
                [
                    'LoginForm[username]',
                    'loginform-username',
                ],
            ],
            [
                [
                    'Order',
                    '[0]quantity',
                    false,
                    '[0]quantity',
                ],
                [
                    'Order[0][quantity]',
                    'order-0-quantity',
                ],
            ],
            [
                [
                    'Post',
                    'tags',
                    true,
                    'tags',
                ],
                [
                    'Post[tags][]',
                    'post-tags',
                ],
            ],
            [
                [
                    '',
                    'search',
                    false,
                    'search',
                ],
                [
                    'search',
                    'search',
                ],
            ],
            [
                [
                    'Profile',
                    'address[city]',
                    false,
                    'address[city]',
                ],
                [
                    'Profile[address][city]',
                    'profile-address-city',
                ],
            ],
            [
                [
                    'Événement',
                    'titre_principal',
                    false,
                    'titre_principal',
                ],
                [
                    'Événement[titre_principal]',
                    'événement-titre_principal',
                ],
            ],
            [
                [
                    'Form',
                    'items[0][label.text]',
                    false,
                    'items[0][label.text]',
                ],
                [
                    'Form[items][0][label.text]',
                    'form-items-0-label-text',
                ],
            ],
        ];
    }

    /**
     * Normalizes value lists with {@see Enum::normalizeArray()} and {@see Enum::normalizeStringArray()}.
     *
     * @param list<mixed> $batch Inputs of `enum-normalize` cases.
     *
     * @return list<array{mixed[], string[]}> Normalized values and their strings of each call.
     */
    private static function normalizeEnums(array $batch): array
    {
        $results = [];

        foreach ($batch as $values) {
            /** @var mixed[] $values */
            $results[] = [
                Enum::normalizeArray($values),
                Enum::normalizeStringArray($values),
            ];
        }

        return $results;
    }

    /**
     * Normalizes attribute keys with a prefix.
     *
     * @param list<mixed> $batch Inputs of `attribute-bag-normalize-key` cases.
     *
     * @return list<string> Normalized key of each call.
     */
    private static function normalizeKeys(array $batch): array
    {
        $results = [];

        foreach ($batch as $item) {
            /** @var array{string|Stringable|UnitEnum, string} $item */
            [$key, $prefix] = $item;

            $results[] = AttributeBag::normalizeKey($key, $prefix);
        }

        return $results;
    }

    /**
     * Collapses repeated line breaks.
     *
     * @param list<mixed> $batch Inputs of `line-break` cases.
     *
     * @return list<string> Normalized text of each call.
     */
    private static function normalizeLineBreaks(array $batch): array
    {
        $results = [];

        foreach ($batch as $content) {
            /** @var string|null $content */
            $results[] = LineBreakNormalizer::normalize($content);
        }

        return $results;
    }

    /**
     * Normalizes attribute arrays without encoding.
     *
     * @param list<mixed> $batch Inputs of `attributes-normalize-raw` cases.
     *
     * @return list<array<string, bool|string>> Normalized attributes of each call.
     */
    private static function normalizeRawAttributes(array $batch): array
    {
        $results = [];

        foreach ($batch as $attributes) {
            /** @var mixed[] $attributes */
            $results[] = Attributes::normalizeAttributes($attributes, false);
        }

        return $results;
    }

    /**
     * Returns the message that rejects a value missing from an allow-list of backed enum cases.
     *
     * Built from the message format and the case values, without the helpers under measurement.
     *
     * @param string $value Rejected value.
     * @param string $argumentName Argument name reported by the message.
     * @param list<ButtonSize|HeadingLevel|InputType|Role> $allowed Allow-list of the call.
     */
    private static function notInList(string $value, string $argumentName, array $allowed): string
    {
        $values = [];

        foreach ($allowed as $case) {
            $values[] = $case->value;
        }

        return sprintf(
            "Value '%s' is not in the list of valid values for '%s': '%s'.",
            $value,
            $argumentName,
            implode("', '", $values),
        );
    }

    /**
     * Returns the distinct inputs of a case, each with its expected output.
     *
     * @throws InvalidArgumentException if the name is unknown.
     *
     * @return list<array{mixed, mixed}>
     */
    private static function pairs(string $case): array
    {
        return match ($case) {
            'attribute-bag-builder' => self::attributeBagBuilder(),
            'attribute-bag-normalize-key' => self::attributeBagNormalizeKey(),
            'attribute-bag-set-many-replace' => self::attributeBagSetManyReplace(),
            'attributes-boolean-null' => self::attributesBooleanNull(),
            'attributes-class-array' => self::attributesClassArray(),
            'attributes-enum-values' => self::attributesEnumValues(),
            'attributes-escaping' => self::attributesEscaping(),
            'attributes-flat-eight' => self::attributesFlatEight(),
            'attributes-flat-four' => self::attributesFlatFour(),
            'attributes-flat-one' => self::attributesFlatOne(),
            'attributes-many' => self::attributesMany(),
            'attributes-multibyte' => self::attributesMultibyte(),
            'attributes-normalize-raw' => self::attributesNormalizeRaw(),
            'attributes-normalize-raw-strings' => self::attributesNormalizeRawStrings(),
            'attributes-page' => self::attributesPage(),
            'attributes-page-tailwind' => self::attributesPageTailwind(),
            'attributes-prefixed-arrays' => self::attributesPrefixedArrays(),
            'attributes-style-array' => self::attributesStyleArray(),
            'attributes-svg-path' => self::attributesSvgPath(),
            'attributes-typical-tags' => self::attributesTypicalTags(),
            'css-class-add-array' => self::cssClassAddArray(),
            'css-class-add-fallback' => self::cssClassAddFallback(),
            'css-class-add-string' => self::cssClassAddString(),
            'css-class-add-tailwind' => self::cssClassAddTailwind(),
            'css-class-render' => self::cssClassRender(),
            'encode-content-long' => self::encodeContentLong(),
            'encode-content-short' => self::encodeContentShort(),
            'encode-value-multibyte' => self::encodeValueMultibyte(),
            'encode-value-short' => self::encodeValueShort(),
            'enum-normalize' => self::enumNormalize(),
            'line-break-invalid-utf8' => self::lineBreakInvalidUtf8(),
            'line-break-text' => self::lineBreakText(),
            'naming-class-and-arrayable-name' => self::namingClassAndArrayableName(),
            'naming-convert-pattern' => self::namingConvertPattern(),
            'naming-input-name-id' => self::namingInputNameId(),
            'template-element' => self::templateElement(),
            'template-field' => self::templateField(),
            'validator-numeric' => self::validatorNumeric(),
            'validator-one-of' => self::validatorOneOf(),
            'validator-one-of-empty-large' => self::validatorOneOfEmptyLarge(),
            'validator-one-of-enum' => self::validatorOneOfEnum(),
            'validator-one-of-enum-empty' => self::validatorOneOfEnumEmpty(),
            'validator-one-of-enum-instance' => self::validatorOneOfEnumInstance(),
            'validator-one-of-enum-reject-large' => self::validatorOneOfEnumRejectLarge(),
            'validator-one-of-enum-reject-medium' => self::validatorOneOfEnumRejectMedium(),
            'validator-one-of-enum-reject-type' => self::validatorOneOfEnumRejectType(),
            'validator-one-of-enum-stringable' => self::validatorOneOfEnumStringable(),
            'validator-one-of-empty-medium' => self::validatorOneOfEmptyMedium(),
            'validator-one-of-int-list' => self::validatorOneOfIntList(),
            'validator-one-of-pure-enum' => self::validatorOneOfPureEnum(),
            'validator-one-of-reject-large' => self::validatorOneOfRejectLarge(),
            'validator-one-of-reject-medium' => self::validatorOneOfRejectMedium(),
            'validator-one-of-reject-small' => self::validatorOneOfRejectSmall(),
            'validator-one-of-stringable-item' => self::validatorOneOfStringableItem(),
            default => throw new InvalidArgumentException(sprintf('Unknown case "%s".', $case)),
        };
    }

    /**
     * Validates values that allow-lists reject.
     *
     * @param list<mixed> $batch Inputs of `validator-one-of-reject` cases.
     *
     * @return list<string|null> Exception message of each call, or `null` for a call that returned.
     */
    private static function rejectOneOf(array $batch): array
    {
        $results = [];

        foreach ($batch as $item) {
            /** @var array{int|string|Stringable|UnitEnum|null, list<scalar|UnitEnum|null>, string|UnitEnum} $item */
            [$value, $allowed, $argumentName] = $item;

            try {
                Validator::oneOf($value, $allowed, $argumentName);

                $results[] = null;
            } catch (InvalidArgumentException $exception) {
                $results[] = $exception->getMessage();
            }
        }

        return $results;
    }

    /**
     * Validates values that enum classes reject.
     *
     * @param list<mixed> $batch Inputs of `validator-one-of-enum-reject` cases.
     *
     * @return list<string|null> Exception message of each call, or `null` for a call that returned.
     */
    private static function rejectOneOfEnum(array $batch): array
    {
        $results = [];

        foreach ($batch as $item) {
            /** @var array{int|string|Stringable|UnitEnum|null, class-string<BackedEnum>, string|UnitEnum} $item */
            [$value, $enum, $argumentName] = $item;

            try {
                Validator::oneOfEnum($value, $enum, $argumentName);

                $results[] = null;
            } catch (InvalidArgumentException $exception) {
                $results[] = $exception->getMessage();
            }
        }

        return $results;
    }

    /**
     * Renders attribute arrays as HTML.
     *
     * @param list<mixed> $batch Inputs of `attributes-render` cases.
     *
     * @return list<string> Rendered attributes of each call.
     */
    private static function renderAttributes(array $batch): array
    {
        $results = [];

        foreach ($batch as $attributes) {
            /** @var mixed[] $attributes */
            $results[] = Attributes::render($attributes);
        }

        return $results;
    }

    /**
     * Renders class names validated against an allow-list.
     *
     * @param list<mixed> $batch Inputs of `css-class-render` cases.
     *
     * @return list<string> Class name of each call.
     */
    private static function renderClasses(array $batch): array
    {
        $results = [];

        foreach ($batch as $item) {
            /** @var array{string|UnitEnum, string, list<scalar|UnitEnum|null>} $item */
            [$class, $baseClass, $allowed] = $item;

            $results[] = CSSClass::render($class, $baseClass, $allowed);
        }

        return $results;
    }

    /**
     * Renders templates with token values.
     *
     * @param list<mixed> $batch Inputs of `template-render` cases.
     *
     * @return list<string> Rendered template of each call.
     */
    private static function renderTemplates(array $batch): array
    {
        $results = [];

        foreach ($batch as $item) {
            /** @var array{string, array<string, string>} $item */
            [$template, $tokenValues] = $item;

            $results[] = Template::render($template, $tokenValues);
        }

        return $results;
    }

    /**
     * Repeats a list.
     *
     * @param list<mixed> $values Values to repeat.
     * @param int $times Number of repetitions.
     *
     * @return list<mixed>
     */
    private static function repeat(array $values, int $times): array
    {
        $repeated = [];

        for ($time = 0; $time < $times; ++$time) {
            foreach ($values as $value) {
                $repeated[] = $value;
            }
        }

        return $repeated;
    }

    /**
     * Merges values into attribute bags with a prefix, then replaces a copy of each bag.
     *
     * @param list<mixed> $batch Inputs of `attribute-bag-set-many-replace` cases.
     *
     * @return list<array{mixed[], mixed[]}> Merged bag and replaced copy of each call.
     */
    private static function setManyAndReplace(array $batch): array
    {
        $results = [];

        foreach ($batch as $item) {
            /** @var array{mixed[], mixed[], string, mixed[], string} $item */
            [$bag, $values, $prefix, $replacement, $replacementPrefix] = $item;

            AttributeBag::setMany($bag, $values, $prefix);

            $replaced = $bag;

            AttributeBag::replace($replaced, $replacement, $replacementPrefix);

            $results[] = [$bag, $replaced];
        }

        return $results;
    }

    /**
     * Returns a `Stringable` whose string is the given value.
     */
    private static function stringable(string $value): Stringable
    {
        return new readonly class ($value) implements Stringable {
            /**
             * @param string $value String that the object converts to.
             */
            public function __construct(private string $value) {}

            /**
             * Returns the wrapped string.
             */
            public function __toString(): string
            {
                return $this->value;
            }
        };
    }

    /**
     * Pairs of the default element template, with empty and filled prefix and suffix, and literal `\n` separators.
     *
     * @return list<array{mixed, mixed}>
     */
    private static function templateElement(): array
    {
        return [
            [
                [
                    "{prefix}\n{tag}\n{suffix}",
                    [
                        '{prefix}' => '',
                        '{tag}' => '<button class="btn">Save</button>',
                        '{suffix}' => '',
                    ],
                ],
                '<button class="btn">Save</button>',
            ],
            [
                [
                    "{prefix}\n{tag}\n{suffix}",
                    [
                        '{prefix}' => '<span class="input-group-text">@</span>',
                        '{tag}' => '<input type="text" name="user">',
                        '{suffix}' => '<div class="form-text">Your handle.</div>',
                    ],
                ],
                "<span class=\"input-group-text\">@</span>\n<input type=\"text\" name=\"user\">\n"
                . '<div class="form-text">Your handle.</div>',
            ],
            [
                [
                    '{label}\n{input}\n{hint}\n{error}',
                    [
                        '{label}' => '<label for="email">Email</label>',
                        '{input}' => '<input type="email" id="email">',
                        '{hint}' => '<div class="form-text">We never share it.</div>',
                        '{error}' => '',
                    ],
                ],
                "<label for=\"email\">Email</label>\n<input type=\"email\" id=\"email\">\n"
                . '<div class="form-text">We never share it.</div>',
            ],
        ];
    }

    /**
     * Pairs of form field templates with `\r\n` line endings, literal `\n` separators and empty tokens.
     *
     * @return list<array{mixed, mixed}>
     */
    private static function templateField(): array
    {
        return [
            [
                [
                    "<div class=\"{wrapperClass}\">\r\n{label}\r\n{beforeInput}\r\n{input}\r\n{afterInput}\r\n{hint}"
                    . "\r\n{error}\r\n</div>",
                    [
                        '{wrapperClass}' => 'mb-3 field-email',
                        '{label}' => '<label class="form-label" for="email">Email</label>',
                        '{beforeInput}' => '',
                        '{input}' => '<input type="email" class="form-control" id="email" name="email">',
                        '{afterInput}' => '',
                        '{hint}' => '<div class="form-text">We never share your email.</div>',
                        '{error}' => '',
                    ],
                ],
                "<div class=\"mb-3 field-email\">\n<label class=\"form-label\" for=\"email\">Email</label>\n"
                . "<input type=\"email\" class=\"form-control\" id=\"email\" name=\"email\">\n"
                . "<div class=\"form-text\">We never share your email.</div>\n</div>",
            ],
            [
                [
                    '{prefix}\n<fieldset class="{class}">\n<legend>{legend}</legend>\n{items}\n{hint}\n{error}\n'
                    . '</fieldset>\n{suffix}',
                    [
                        '{prefix}' => '',
                        '{class}' => 'choice-list',
                        '{legend}' => 'Notifications',
                        '{items}' => "<div class=\"form-check\">Email</div>\n<div class=\"form-check\">SMS</div>",
                        '{hint}' => '',
                        '{error}' => '<div class="invalid-feedback">Choose one.</div>',
                        '{suffix}' => '',
                    ],
                ],
                "<fieldset class=\"choice-list\">\n<legend>Notifications</legend>\n"
                . "<div class=\"form-check\">Email</div>\n<div class=\"form-check\">SMS</div>\n"
                . "<div class=\"invalid-feedback\">Choose one.</div>\n</fieldset>",
            ],
        ];
    }

    /**
     * Checks integer-like, positive and offset values.
     *
     * @param list<mixed> $batch Inputs of `validator-numeric` cases.
     *
     * @return list<array{bool, bool, bool}> Results of `intLike()`, `positiveLike()` and `offsetLike()` of each call.
     */
    private static function validateNumbers(array $batch): array
    {
        $results = [];

        foreach ($batch as $item) {
            /** @var array{int|string|Stringable, int|null, int|null} $item */
            [$value, $min, $max] = $item;

            $results[] = [
                Validator::intLike($value, $min, $max),
                Validator::positiveLike($value, $min, $max),
                Validator::offsetLike($value),
            ];
        }

        return $results;
    }

    /**
     * Validates values against allow-lists; every value of these cases passes.
     *
     * @param list<mixed> $batch Inputs of `validator-one-of` cases.
     *
     * @return list<bool> `true` for each call that returned without an exception.
     */
    private static function validateOneOf(array $batch): array
    {
        $results = [];

        foreach ($batch as $item) {
            /** @var array{int|string|Stringable|UnitEnum|null, list<scalar|UnitEnum|null>, string|UnitEnum} $item */
            [$value, $allowed, $argumentName] = $item;

            Validator::oneOf($value, $allowed, $argumentName);

            $results[] = true;
        }

        return $results;
    }

    /**
     * Validates values against the cases of enum classes; every value of these cases passes.
     *
     * @param list<mixed> $batch Inputs of `validator-one-of-enum` cases.
     *
     * @return list<bool> `true` for each call that returned without an exception.
     */
    private static function validateOneOfEnum(array $batch): array
    {
        $results = [];

        foreach ($batch as $item) {
            /** @var array{int|string|Stringable|UnitEnum|null, class-string<BackedEnum>, string|UnitEnum} $item */
            [$value, $enum, $argumentName] = $item;

            Validator::oneOfEnum($value, $enum, $argumentName);

            $results[] = true;
        }

        return $results;
    }

    /**
     * Pairs of integer-like, decimal, signed, exponent, percentage and `Stringable` values with and without bounds.
     *
     * @return list<array{mixed, mixed}>
     */
    private static function validatorNumeric(): array
    {
        return [
            [
                [
                    '42',
                    1,
                    100,
                ],
                [
                    true,
                    true,
                    false,
                ],
            ],
            [
                [
                    '+7',
                    null,
                    null,
                ],
                [
                    true,
                    true,
                    false,
                ],
            ],
            [
                [
                    '-3',
                    null,
                    null,
                ],
                [
                    false,
                    false,
                    false,
                ],
            ],
            [
                [
                    15,
                    0,
                    10,
                ],
                [
                    false,
                    false,
                    false,
                ],
            ],
            [
                [
                    '50%',
                    null,
                    null,
                ],
                [
                    false,
                    false,
                    true,
                ],
            ],
            [
                [
                    '0.5',
                    null,
                    null,
                ],
                [
                    false,
                    true,
                    true,
                ],
            ],
            [
                [
                    '1e3',
                    null,
                    null,
                ],
                [
                    false,
                    false,
                    false,
                ],
            ],
            [
                [
                    self::stringable('12'),
                    10,
                    20,
                ],
                [
                    true,
                    true,
                    false,
                ],
            ],
            [
                [
                    ' 5',
                    null,
                    null,
                ],
                [
                    false,
                    false,
                    false,
                ],
            ],
            [
                [
                    '150%',
                    null,
                    null,
                ],
                [
                    false,
                    false,
                    false,
                ],
            ],
        ];
    }

    /**
     * Pairs of allowed values as enums, strings, a `Stringable`, an integer, `null` and `''`, against allow-lists of up
     * to 22 enum cases.
     *
     * @return list<array{mixed, mixed}>
     */
    private static function validatorOneOf(): array
    {
        return [
            [
                [
                    InputType::EMAIL,
                    InputType::cases(),
                    'type',
                ],
                true,
            ],
            [
                [
                    'password',
                    InputType::cases(),
                    'type',
                ],
                true,
            ],
            [
                [
                    'week',
                    InputType::cases(),
                    'type',
                ],
                true,
            ],
            [
                [
                    null,
                    InputType::cases(),
                    'type',
                ],
                true,
            ],
            [
                [
                    '',
                    ButtonSize::cases(),
                    'size',
                ],
                true,
            ],
            [
                [
                    ButtonSize::MEDIUM,
                    [
                        'sm',
                        'md',
                        'lg',
                    ],
                    'size',
                ],
                true,
            ],
            [
                [
                    self::stringable('lg'),
                    ButtonSize::cases(),
                    'size',
                ],
                true,
            ],
            [
                [
                    3,
                    [
                        1,
                        2,
                        3,
                        4,
                        5,
                        6,
                    ],
                    'level',
                ],
                true,
            ],
            [
                [
                    HeadingLevel::FOUR,
                    HeadingLevel::cases(),
                    InputType::NUMBER,
                ],
                true,
            ],
        ];
    }

    /**
     * Pairs of `null` and `''` against the 99 cases of {@see Role}, which the allow-list normalizes before the empty
     * value returns.
     *
     * @return list<array{mixed, mixed}>
     */
    private static function validatorOneOfEmptyLarge(): array
    {
        return [
            [
                [
                    null,
                    Role::cases(),
                    'role',
                ],
                true,
            ],
            [
                [
                    '',
                    Role::cases(),
                    'role',
                ],
                true,
            ],
        ];
    }

    /**
     * Pairs of `null` and `''` against the 22 cases of {@see InputType}, which the allow-list normalizes before the
     * empty value returns.
     *
     * @return list<array{mixed, mixed}>
     */
    private static function validatorOneOfEmptyMedium(): array
    {
        return [
            [
                [
                    null,
                    InputType::cases(),
                    'type',
                ],
                true,
            ],
            [
                [
                    '',
                    InputType::cases(),
                    'type',
                ],
                true,
            ],
        ];
    }

    /**
     * Pairs of the first, a middle and the last value of the 22 cases of {@see InputType} and the 99 cases of
     * {@see Role}, and an integer of {@see HeadingLevel}, looked up by enum class.
     *
     * @return list<array{mixed, mixed}>
     */
    private static function validatorOneOfEnum(): array
    {
        return [
            [
                [
                    'button',
                    InputType::class,
                    'type',
                ],
                true,
            ],
            [
                [
                    'number',
                    InputType::class,
                    'type',
                ],
                true,
            ],
            [
                [
                    'week',
                    InputType::class,
                    'type',
                ],
                true,
            ],
            [
                [
                    'alert',
                    Role::class,
                    'role',
                ],
                true,
            ],
            [
                [
                    'menubar',
                    Role::class,
                    'role',
                ],
                true,
            ],
            [
                [
                    'window',
                    Role::class,
                    'role',
                ],
                true,
            ],
            [
                [
                    4,
                    HeadingLevel::class,
                    'level',
                ],
                true,
            ],
        ];
    }

    /**
     * Pairs of `null` and `''` against the enum classes {@see InputType} and {@see Role}, returned before the lookup.
     *
     * @return list<array{mixed, mixed}>
     */
    private static function validatorOneOfEnumEmpty(): array
    {
        return [
            [
                [
                    null,
                    InputType::class,
                    'type',
                ],
                true,
            ],
            [
                [
                    '',
                    InputType::class,
                    'type',
                ],
                true,
            ],
            [
                [
                    null,
                    Role::class,
                    'role',
                ],
                true,
            ],
            [
                [
                    '',
                    Role::class,
                    'role',
                ],
                true,
            ],
        ];
    }

    /**
     * Pairs of cases of the same enum and of another enum with a matching backing value, against the enum classes
     * {@see InputType} and {@see Role}.
     *
     * @return list<array{mixed, mixed}>
     */
    private static function validatorOneOfEnumInstance(): array
    {
        return [
            [
                [
                    InputType::EMAIL,
                    InputType::class,
                    'type',
                ],
                true,
            ],
            [
                [
                    Role::SEARCH,
                    InputType::class,
                    'type',
                ],
                true,
            ],
            [
                [
                    Role::MENUBAR,
                    Role::class,
                    'role',
                ],
                true,
            ],
            [
                [
                    InputType::CHECKBOX,
                    Role::class,
                    'role',
                ],
                true,
            ],
        ];
    }

    /**
     * Pairs of a value missing from the enum class {@see Role}, with the message that rejects it.
     *
     * @return list<array{mixed, mixed}>
     */
    private static function validatorOneOfEnumRejectLarge(): array
    {
        return [
            [
                [
                    'tab-list',
                    Role::class,
                    'role',
                ],
                self::notInList('tab-list', 'role', Role::cases()),
            ],
        ];
    }

    /**
     * Pairs of a value missing from the enum class {@see InputType}, with the message that rejects it.
     *
     * @return list<array{mixed, mixed}>
     */
    private static function validatorOneOfEnumRejectMedium(): array
    {
        return [
            [
                [
                    'datetime',
                    InputType::class,
                    'type',
                ],
                self::notInList('datetime', 'type', InputType::cases()),
            ],
        ];
    }

    /**
     * Pairs of an integer against the string-backed {@see InputType} and a numeric string against the integer-backed
     * {@see HeadingLevel}, which `tryFrom()` refuses before the message is built, with the message that rejects each.
     *
     * @return list<array{mixed, mixed}>
     */
    private static function validatorOneOfEnumRejectType(): array
    {
        return [
            [
                [
                    5,
                    InputType::class,
                    'type',
                ],
                self::notInList('5', 'type', InputType::cases()),
            ],
            [
                [
                    '4',
                    HeadingLevel::class,
                    'level',
                ],
                self::notInList('4', 'level', HeadingLevel::cases()),
            ],
        ];
    }

    /**
     * Pairs of a `Stringable` against the enum classes {@see InputType} and {@see Role}.
     *
     * @return list<array{mixed, mixed}>
     */
    private static function validatorOneOfEnumStringable(): array
    {
        return [
            [
                [
                    self::stringable('email'),
                    InputType::class,
                    'type',
                ],
                true,
            ],
            [
                [
                    self::stringable('menubar'),
                    Role::class,
                    'role',
                ],
                true,
            ],
        ];
    }

    /**
     * Pairs of integers against an allow-list of plain integers, which no enum or string shortcut covers.
     *
     * @return list<array{mixed, mixed}>
     */
    private static function validatorOneOfIntList(): array
    {
        return [
            [
                [
                    1,
                    [
                        1,
                        2,
                        3,
                        4,
                        5,
                        6,
                    ],
                    'level',
                ],
                true,
            ],
            [
                [
                    4,
                    [
                        1,
                        2,
                        3,
                        4,
                        5,
                        6,
                    ],
                    'level',
                ],
                true,
            ],
            [
                [
                    6,
                    [
                        1,
                        2,
                        3,
                        4,
                        5,
                        6,
                    ],
                    'level',
                ],
                true,
            ],
        ];
    }

    /**
     * Pairs of a pure enum and case names against the cases of {@see Alignment}, normalized to their names.
     *
     * @return list<array{mixed, mixed}>
     */
    private static function validatorOneOfPureEnum(): array
    {
        return [
            [
                [
                    Alignment::START,
                    Alignment::cases(),
                    'align',
                ],
                true,
            ],
            [
                [
                    'CENTER',
                    Alignment::cases(),
                    'align',
                ],
                true,
            ],
            [
                [
                    'END',
                    Alignment::cases(),
                    'align',
                ],
                true,
            ],
        ];
    }

    /**
     * Pairs of a value missing from the 99 cases of {@see Role}, with the message that rejects it.
     *
     * @return list<array{mixed, mixed}>
     */
    private static function validatorOneOfRejectLarge(): array
    {
        return [
            [
                [
                    'tab-list',
                    Role::cases(),
                    'role',
                ],
                self::notInList('tab-list', 'role', Role::cases()),
            ],
        ];
    }

    /**
     * Pairs of a value missing from the 22 cases of {@see InputType}, with the message that rejects it.
     *
     * @return list<array{mixed, mixed}>
     */
    private static function validatorOneOfRejectMedium(): array
    {
        return [
            [
                [
                    'datetime',
                    InputType::cases(),
                    'type',
                ],
                self::notInList('datetime', 'type', InputType::cases()),
            ],
        ];
    }

    /**
     * Pairs of a value missing from the 3 cases of {@see ButtonSize}, with the message that rejects it.
     *
     * @return list<array{mixed, mixed}>
     */
    private static function validatorOneOfRejectSmall(): array
    {
        return [
            [
                [
                    'xl',
                    ButtonSize::cases(),
                    'size',
                ],
                self::notInList('xl', 'size', ButtonSize::cases()),
            ],
        ];
    }

    /**
     * Pairs of a string and an enum against an allow-list of `Stringable` items, converted on every call.
     *
     * @return list<array{mixed, mixed}>
     */
    private static function validatorOneOfStringableItem(): array
    {
        $allowed = [
            self::stringable('sm'),
            self::stringable('md'),
            self::stringable('lg'),
        ];

        return [
            [
                [
                    'md',
                    $allowed,
                    'size',
                ],
                true,
            ],
            [
                [
                    ButtonSize::LARGE,
                    $allowed,
                    'size',
                ],
                true,
            ],
        ];
    }
}
