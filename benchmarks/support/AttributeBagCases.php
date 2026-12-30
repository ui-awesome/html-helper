<?php

declare(strict_types=1);

namespace uiawesome\html\helper\benchmarks\support;

use Closure;
use Stringable;
use uiawesome\html\helper\AttributeBag;
use UnitEnum;

/**
 * Cases of {@see AttributeBag}: builder steps, keys and merges, each with the bag or the key it must return.
 *
 * {@see Corpus} for the name, the runner and the repetitions of each case.
 */
final class AttributeBagCases
{
    /**
     * Pairs of builder steps, as the attribute setters of the element packages do: prefixed keys, an enum key, a boolean
     * stored as a string, a closure, a read with a default and a removal.
     *
     * @return list<array{mixed, mixed}>
     */
    public static function builder(): array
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
    public static function normalizeKey(): array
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
                    new StringableValue('toggle'),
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
     * Runs the attribute setter steps of {@see builder()} on an empty bag.
     *
     * @param list<mixed> $batch Id, label, expanded flag, handler and title closure of each call.
     *
     * @return list<array{mixed[], mixed}> Bag and value read back after each sequence.
     */
    public static function runBuilder(array $batch): array
    {
        $results = [];

        foreach ($batch as $item) {
            /**
             * @var array{string, string, bool, string, Closure(): (string|null)} $item
             */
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
     * Normalizes attribute keys with a prefix.
     *
     * @param list<mixed> $batch Key and prefix of each call.
     *
     * @return list<string> Normalized key of each call.
     */
    public static function runNormalizeKey(array $batch): array
    {
        $results = [];

        foreach ($batch as $item) {
            /**
             * @var array{string|Stringable|UnitEnum, string} $item
             */
            [$key, $prefix] = $item;

            $results[] = AttributeBag::normalizeKey($key, $prefix);
        }

        return $results;
    }

    /**
     * Merges values into attribute bags with a prefix, then replaces a copy of each bag.
     *
     * @param list<mixed> $batch Bag, values, prefix, replacement and its prefix of each call.
     *
     * @return list<array{mixed[], mixed[]}> Merged bag and replaced copy of each call.
     */
    public static function runSetManyReplace(array $batch): array
    {
        $results = [];

        foreach ($batch as $item) {
            /**
             * @var array{mixed[], mixed[], string, mixed[], string} $item
             */
            [$bag, $values, $prefix, $replacement, $replacementPrefix] = $item;

            AttributeBag::setMany($bag, $values, $prefix);

            $replaced = $bag;

            AttributeBag::replace($replaced, $replacement, $replacementPrefix);

            $results[] = [$bag, $replaced];
        }

        return $results;
    }

    /**
     * Pairs of `setMany()` on an existing bag, with booleans and `null`, followed by `replace()` on a copy.
     *
     * @return list<array{mixed, mixed}>
     */
    public static function setManyReplace(): array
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
}
