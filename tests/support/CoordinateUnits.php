<?php

declare(strict_types=1);

namespace uiawesome\html\helper\tests\support;

/**
 * Stub string-backed enum with SVG keywords, which contain uppercase letters.
 */
enum CoordinateUnits: string
{
    /**
     * Coordinates relative to the bounding box.
     */
    case OBJECT_BOUNDING_BOX = 'objectBoundingBox';

    /**
     * Coordinates of the current user space.
     */
    case USER_SPACE_ON_USE = 'userSpaceOnUse';
}
