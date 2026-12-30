<?php

declare(strict_types=1);

namespace uiawesome\html\helper\benchmarks\support;

use Stringable;
use uiawesome\html\helper\CSSClass;
use UnitEnum;

/**
 * Cases of {@see CSSClass}: classes merged into attribute arrays, each with the array it must leave.
 *
 * {@see Corpus} for the name, the runner and the repetitions of each case.
 */
final class CSSClassCases
{
    /**
     * Pairs of class arrays with strings, enums, a `Stringable`, integers and `null`.
     *
     * @return list<array{mixed, mixed}>
     */
    public static function addArray(): array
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
                        'd-flex',
                        'active',
                    ],
                    false,
                ],
                ['class' => 'btn btn-sm lg CENTER 1 42 d-flex active'],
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
                    ['class' => new StringableValue('existing stringable')],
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
                ['class' => '123 d-flex'],
            ],
            [
                [
                    [
                        'class' => [
                            'a',
                            'b',
                        ],
                    ],
                    [
                        'c',
                        ButtonSize::MEDIUM,
                    ],
                    true,
                ],
                ['class' => 'c md'],
            ],
        ];
    }

    /**
     * Pairs of utility class strings that need whitespace splitting and per-class validation: repeated spaces, tabs,
     * line breaks, names with special characters and multibyte names.
     *
     * @return list<array{mixed, mixed}>
     */
    public static function addFallback(): array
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
                ['class' => 'card [&>*]:p-4 !font-bold rounded-lg shadow-md hover:shadow-lg transition'],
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
                ['class' => 'btn btn-primary btn-lg w-[calc(100%-2rem)] *:p-2 text-<danger> mt-3'],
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
     * Pairs of space-separated class strings merged into existing classes, with duplicates, special characters, multibyte
     * names and overrides.
     *
     * @return list<array{mixed, mixed}>
     */
    public static function addString(): array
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
                    [
                        'id' => 'x',
                        'class' => 'a b',
                    ],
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
                ['class' => 'card card-body text-<danger> bad;name ok'],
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
    public static function addTailwind(): array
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
                        'id' => 'menu',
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
     * Merges classes into attribute arrays, as the class setters of the element packages do.
     *
     * @param list<mixed> $batch Attribute array, classes and override flag of each call.
     *
     * @return list<mixed[]> Attribute array after each call.
     */
    public static function runAdd(array $batch): array
    {
        $results = [];

        foreach ($batch as $item) {
            /**
             * @var array{mixed[], mixed[]|string|Stringable|UnitEnum|null, bool} $item
             */
            [$attributes, $classes, $override] = $item;

            CSSClass::add($attributes, $classes, $override);

            $results[] = $attributes;
        }

        return $results;
    }
}
