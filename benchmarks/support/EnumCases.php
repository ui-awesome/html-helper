<?php

declare(strict_types=1);

namespace uiawesome\html\helper\benchmarks\support;

use uiawesome\html\helper\Enum;

/**
 * Cases of {@see Enum}: value lists, each with its normalized values and their strings.
 *
 * {@see Corpus} for the name, the runner and the repetitions of each case.
 */
final class EnumCases
{
    /**
     * Pairs of value lists of every kind {@see Enum} normalizes, and the 22 cases of an allow-list enum.
     *
     * @return list<array{mixed, mixed}>
     */
    public static function normalize(): array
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
                    new StringableValue('label'),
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
     * Normalizes value lists with {@see Enum::normalizeArray()} and {@see Enum::normalizeStringArray()}.
     *
     * @param list<mixed> $batch Value lists, one per call.
     *
     * @return list<array{mixed[], string[]}> Normalized values and their strings of each call.
     */
    public static function runNormalize(array $batch): array
    {
        $results = [];

        foreach ($batch as $values) {
            /**
             * @var mixed[] $values
             */
            $results[] = [
                Enum::normalizeArray($values),
                Enum::normalizeStringArray($values),
            ];
        }

        return $results;
    }
}
