<?php

declare(strict_types=1);

namespace uiawesome\html\helper\tests\support;

/**
 * Stub string-backed enum whose value holds two class names.
 */
enum Variant: string
{
    /**
     * Two class names in one value.
     */
    case PRIMARY = 'btn btn-primary';
}
