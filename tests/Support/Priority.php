<?php

declare(strict_types=1);

namespace UIAwesome\Html\Helper\Tests\Support;

/**
 * Stub integer-backed enum whose cases are not declared in the order of their backing values.
 */
enum Priority: int
{
    /**
     * The high priority.
     */
    case HIGH = 3;

    /**
     * The low priority.
     */
    case LOW = 1;

    /**
     * The medium priority.
     */
    case MEDIUM = 2;
}
