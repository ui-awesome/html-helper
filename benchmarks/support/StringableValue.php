<?php

declare(strict_types=1);

namespace uiawesome\html\helper\benchmarks\support;

use Stringable;

/**
 * `Stringable` used by the benchmark corpus, whose string is the given value.
 */
final readonly class StringableValue implements Stringable
{
    /**
     * Wraps a string.
     *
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
}
