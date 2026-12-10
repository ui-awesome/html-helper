<?php

declare(strict_types=1);

namespace UIAwesome\Html\Helper\Benchmarks\Support;

/**
 * String-backed enum of CSS class suffixes used by the benchmark corpus.
 */
enum ButtonSize: string
{
    /**
     * Large size, rendered with the `lg` suffix.
     */
    case LARGE = 'lg';

    /**
     * Medium size, rendered with the `md` suffix.
     */
    case MEDIUM = 'md';

    /**
     * Small size, rendered with the `sm` suffix.
     */
    case SMALL = 'sm';
}
