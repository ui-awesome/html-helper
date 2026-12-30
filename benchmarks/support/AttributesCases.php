<?php

declare(strict_types=1);

namespace uiawesome\html\helper\benchmarks\support;

use uiawesome\html\helper\Attributes;

use function intdiv;
use function str_repeat;

/**
 * Cases of {@see Attributes}: attribute arrays, each with the HTML or the normalized array it must return.
 *
 * {@see Corpus} for the name, the runner and the repetitions of each case.
 */
final class AttributesCases
{
    /**
     * Pairs of attribute arrays and their HTML, one array of each kind the attribute renderer handles in sequence.
     *
     * @return list<array{mixed, mixed}>
     */
    public static function booleanNull(): array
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
                ' value="" readonly disabled required autofocus',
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
                    '@click' => 'open = true',
                    ':class' => 'state',
                    'xlink:href' => '#icon',
                    'aria-expanded' => false,
                ],
                ' @click="open = true" :class="state" xlink:href="#icon" aria-expanded="false"',
            ],
        ];
    }

    /**
     * Pairs of class arrays with strings, enums and values to encode.
     *
     * @return list<array{mixed, mixed}>
     */
    public static function classArray(): array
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
    public static function enumValues(): array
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
    public static function escaping(): array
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
    public static function flatEight(): array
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
    public static function flatFour(): array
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
    public static function flatOne(): array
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
    public static function many(): array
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
    public static function multibyte(): array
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
                    'data' => [
                        'emoji' => '🎉 Launch',
                        'name' => 'Zoë',
                    ],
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
    public static function normalizeRaw(): array
    {
        return [
            [
                [
                    'class' => [
                        'icon',
                        'icon-check',
                    ],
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
                    'style' => [
                        'fill' => 'currentColor',
                        'opacity' => 0.5,
                    ],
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
    public static function normalizeRawStrings(): array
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
    public static function page(): array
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
                        'class' => [
                            'cell',
                            "col-{$col}",
                        ],
                        'data' => [
                            'row' => $row,
                            'col' => $col,
                        ],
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
     * Pairs of 1,000 attribute arrays of the five shapes of {@see page()}, with Tailwind-style class lists of
     * 6 to 15 utility classes.
     *
     * @return list<array{mixed, mixed}>
     */
    public static function pageTailwind(): array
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
                        'class' => [
                            'px-3',
                            'py-4',
                            'text-sm',
                            'whitespace-nowrap',
                            'text-gray-500',
                            "col-start-{$col}",
                        ],
                        'data' => [
                            'row' => $row,
                            'col' => $col,
                        ],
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
    public static function prefixedArrays(): array
    {
        return [
            [
                [
                    'data' => [
                        'id' => 42,
                        'action' => 'remove',
                        'confirm' => 'Delete this item?',
                        'payload' => [
                            'ids' => [
                                1,
                                2,
                                3,
                            ],
                            'force' => true,
                        ],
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
                            'boundary' => 'viewport',
                        ],
                    ],
                ],
                ' data-tooltip="Save &amp; close" data-options=\'{"placement":"top","boundary":"viewport"}\'',
            ],
        ];
    }

    /**
     * Normalizes attribute arrays without encoding.
     *
     * @param list<mixed> $batch Attribute arrays, one per call.
     *
     * @return list<array<string, bool|string>> Normalized attributes of each call.
     */
    public static function runNormalizeRaw(array $batch): array
    {
        $results = [];

        foreach ($batch as $attributes) {
            /**
             * @var mixed[] $attributes
             */
            $results[] = Attributes::normalizeAttributes($attributes, false);
        }

        return $results;
    }

    /**
     * Renders attribute arrays as HTML.
     *
     * @param list<mixed> $batch Attribute arrays, one per call.
     *
     * @return list<string> Rendered attributes of each call.
     */
    public static function runRender(array $batch): array
    {
        $results = [];

        foreach ($batch as $attributes) {
            /**
             * @var mixed[] $attributes
             */
            $results[] = Attributes::render($attributes);
        }

        return $results;
    }

    /**
     * Pairs of `style` arrays with strings, numbers, nulls, values to encode and a nested array.
     *
     * @return list<array{mixed, mixed}>
     */
    public static function styleArray(): array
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
    public static function svgPath(): array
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
    public static function typicalTags(): array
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
                ' id="loginform-username" name="LoginForm[username]" type="text" value="" maxlength="64"'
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
}
