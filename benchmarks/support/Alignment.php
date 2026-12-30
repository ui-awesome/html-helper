<?php

declare(strict_types=1);

namespace uiawesome\html\helper\benchmarks\support;

/**
 * Pure enum used by the benchmark corpus, normalized to its case name.
 */
enum Alignment
{
    /**
     * Aligns content to the center.
     */
    case CENTER;

    /**
     * Aligns content to the end.
     */
    case END;

    /**
     * Aligns content to the start.
     */
    case START;
}
