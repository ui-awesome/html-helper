<?php

declare(strict_types=1);

namespace uiawesome\html\helper\tests\support;

/**
 * Stub string-backed enum used by test fixtures.
 */
enum Key: string
{
    /**
     * ARIA label key.
     */
    case ARIA_LABEL = 'aria-label';

    /**
     * Data toggle key.
     */
    case DATA_TOGGLE = 'data-toggle';

    /**
     * On click key.
     */
    case ON_CLICK = 'onclick';
}
