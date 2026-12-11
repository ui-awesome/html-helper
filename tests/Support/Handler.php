<?php

declare(strict_types=1);

namespace UIAwesome\Html\Helper\Tests\Support;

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
