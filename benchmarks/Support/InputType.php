<?php

declare(strict_types=1);

namespace UIAwesome\Html\Helper\Benchmarks\Support;

/**
 * String-backed enum of the HTML input types, the size of the allow-lists that attribute packages validate against.
 */
enum InputType: string
{
    /**
     * The `button` input type.
     */
    case BUTTON = 'button';

    /**
     * The `checkbox` input type.
     */
    case CHECKBOX = 'checkbox';

    /**
     * The `color` input type.
     */
    case COLOR = 'color';

    /**
     * The `date` input type.
     */
    case DATE = 'date';

    /**
     * The `datetime-local` input type.
     */
    case DATETIME_LOCAL = 'datetime-local';

    /**
     * The `email` input type.
     */
    case EMAIL = 'email';

    /**
     * The `file` input type.
     */
    case FILE = 'file';

    /**
     * The `hidden` input type.
     */
    case HIDDEN = 'hidden';

    /**
     * The `image` input type.
     */
    case IMAGE = 'image';

    /**
     * The `month` input type.
     */
    case MONTH = 'month';

    /**
     * The `number` input type.
     */
    case NUMBER = 'number';

    /**
     * The `password` input type.
     */
    case PASSWORD = 'password';

    /**
     * The `radio` input type.
     */
    case RADIO = 'radio';

    /**
     * The `range` input type.
     */
    case RANGE = 'range';

    /**
     * The `reset` input type.
     */
    case RESET = 'reset';

    /**
     * The `search` input type.
     */
    case SEARCH = 'search';

    /**
     * The `submit` input type.
     */
    case SUBMIT = 'submit';

    /**
     * The `tel` input type.
     */
    case TEL = 'tel';

    /**
     * The `text` input type.
     */
    case TEXT = 'text';

    /**
     * The `time` input type.
     */
    case TIME = 'time';

    /**
     * The `url` input type.
     */
    case URL = 'url';

    /**
     * The `week` input type.
     */
    case WEEK = 'week';
}
