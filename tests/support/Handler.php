<?php

declare(strict_types=1);

namespace uiawesome\html\helper\tests\support;

/**
 * Stub string-backed enum whose `onclick` case shares its backing value with {@see Key::ON_CLICK}.
 */
enum Handler: string
{
    /**
     * The `onchange` event handler.
     */
    case CHANGE = 'onchange';

    /**
     * The `onclick` event handler.
     */
    case CLICK = 'onclick';
}
