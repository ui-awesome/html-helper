<?php

declare(strict_types=1);

namespace UIAwesome\Html\Helper\Benchmarks\Support;

/**
 * Integer-backed enum used by the benchmark corpus.
 */
enum HeadingLevel: int
{
    /**
     * Heading level 5.
     */
    case FIVE = 5;

    /**
     * Heading level 4.
     */
    case FOUR = 4;

    /**
     * Heading level 1.
     */
    case ONE = 1;

    /**
     * Heading level 6.
     */
    case SIX = 6;

    /**
     * Heading level 3.
     */
    case THREE = 3;

    /**
     * Heading level 2.
     */
    case TWO = 2;
}
