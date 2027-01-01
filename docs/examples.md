# Usage examples

This document provides practical, framework-agnostic examples of how to use the helpers provided by this package.

All helpers are static and designed to be used in view rendering, template generation, and HTML/SVG workflows.

## Attributes

### Render a button with data and boolean attributes

```php
<?php

declare(strict_types=1);

use uiawesome\html\helper\Attributes;

$attributes = [
    'id' => 'submit-btn',
    'class' => ['btn', 'btn-primary'],
    'type' => 'submit',
    'disabled' => false,
    'data' => [
        'action' => 'save',
        'payload' => [
            'draft' => true,
            'source' => 'toolbar',
        ],
    ],
    'aria' => ['label' => 'Save changes'],
];

echo '<button' . Attributes::render($attributes) . '>Save</button>';
// <button class="btn btn-primary" id="submit-btn" type="submit" data-action="save" data-payload='{"draft":true,"source":"toolbar"}' aria-label="Save changes">Save</button>
```

### Omit an attribute or render an empty value

`null`, `false` and an empty string omit an attribute, and `true` renders it without a value. The empty string is
rendered only where the HTML standard gives it a meaning that a missing attribute does not have:

| Attribute          | Meaning of the empty string                                      |
| ------------------ | ---------------------------------------------------------------- |
| `alt`              | The image is decorative.                                         |
| `headers`          | The table cell has no header cells.                              |
| `href`             | The link leads to the document itself.                           |
| `lang`, `xml:lang` | The language is unknown.                                         |
| `sandbox`          | The frame has every restriction.                                 |
| `value`            | The value is empty, as in the `<option>` that asks for a choice. |

```php
<?php

declare(strict_types=1);

use uiawesome\html\helper\Attributes;

echo '<img'
    . Attributes::render(
        [
            'src' => 'line.svg',
            'alt' => '',
            'title' => '',
            'class' => [],
        ],
    )
    . '>';
// <img src="line.svg" alt="">

echo '<button'
    . Attributes::render(
        [
            'disabled' => true,
            'hidden' => false,
            'data-menu' => true,
            'aria-expanded' => false,
        ],
    )
    . '>';
// <button disabled data-menu aria-expanded="false">
```

An `aria-*` attribute gets the text `true` or `false`, because ARIA states have no form without a value. So does a
boolean inside an `aria`, `data`, `ng` or `on` array: `['data' => ['menu' => true]]` renders `data-menu="true"`, which
the CSS selector `[data-menu]` matches too.

`Attributes::merge()` reads a boolean as `render()` does, so `render()` writes the merged attributes as it writes the
given ones: a boolean under a full name such as `data-menu` stays a boolean, one of an `aria-*` attribute becomes its
text, and one of an enumerated attribute of the table below becomes its keyword, such as `on` for `autocomplete`. An
`AttributeBag` stores the text for an `aria-*`, `data-*`, `ng-*` or `on*` attribute under either form, so `data-menu`
set to `true` there renders `data-menu="true"`.

Some HTML attributes look like boolean ones and are not: they are enumerated attributes with a keyword for each state,
so a boolean renders its keyword.

| Attributes                                                         | `true` | `false` |
| ------------------------------------------------------------------ | ------ | ------- |
| `autocomplete`, `autocorrect`                                      | `on`   | `off`   |
| `contenteditable`, `draggable`, `spellcheck`, `writingsuggestions` | `true` | `false` |
| `translate`                                                        | `yes`  | `no`    |

```php
<?php

declare(strict_types=1);

use uiawesome\html\helper\Attributes;

echo '<li'
    . Attributes::render(
        [
            'draggable' => true,
            'spellcheck' => false,
            'hidden' => true,
        ],
    )
    . '>';
// <li draggable="true" spellcheck="false" hidden>
```

### Merge the attributes of several sources

`Attributes::merge()` joins arrays in order, for example the defaults of a component, the attributes of a theme and
those of the caller. Classes accumulate, the last value of any other attribute wins, and `null` removes the attribute.
An empty string that wins is not rendered either, except in the attributes above.

```php
<?php

declare(strict_types=1);

use uiawesome\html\helper\Attributes;

$defaults = [
    'class' => 'btn',
    'type' => 'button',
    'aria-label' => 'Save',
    'title' => 'Save',
];
$caller = [
    'class' => 'btn-primary',
    'aria' => ['label' => 'Save changes'],
    'title' => null,
];

echo '<button' . Attributes::render(Attributes::merge($defaults, $caller)) . '>';
// <button class="btn btn-primary" type="button" aria-label="Save changes">
```

`['aria' => ['label' => '...']]` and `aria-label` are the same attribute, so the last one wins whatever its form. The
same holds for `data`, `ng` and `on`, in an `AttributeBag` and in one array that has both forms. The merged array and
the bag hold the full names.

### Use attribute names of frontend frameworks

Every name that the HTML syntax allows is rendered. A name that it does not allow, such as `on click` or `data-`, throws
`InvalidArgumentException`.

```php
<?php

declare(strict_types=1);

use uiawesome\html\helper\Attributes;

echo '<button'
    . Attributes::render(
        [
            '@click' => 'open = !open',
            'data' => ['on:click' => '$open = true'],
        ],
    )
    . '>';
// <button data-on:click="$open = true" @click="open = !open">
```

### Prepare raw attributes for DOMDocument (avoid double-escaping)

When you insert attributes via DOM APIs, the DOM engine will escape values itself. In that case, normalize attributes
with `encode: false`.

```php
<?php

declare(strict_types=1);

use uiawesome\html\helper\Attributes;

$attributes = [
    'title' => '5 < 10',
    'data-config' => ['key' => '<raw>'],
    'required' => true,
];

$raw = Attributes::normalizeAttributes($attributes, encode: false);

foreach ($raw as $name => $value) {
    if ($value === true) {
        // DOM APIs expect strings; boolean attributes are represented by their presence.
        $domElement->setAttribute($name, $name);
        continue;
    }

    $domElement->setAttribute($name, $value);
}
```

### Normalize prefixed keys (aria/data/on)

```php
<?php

declare(strict_types=1);

use uiawesome\html\helper\AttributeBag;

$ariaLabel = AttributeBag::normalizeKey('label', 'aria-');
// aria-label

$dataId = AttributeBag::normalizeKey('id', 'data-');
// data-id

$onClick = AttributeBag::normalizeKey('click', 'on');
// onclick
```

## CSSClass

### Merge classes into an attribute array

```php
<?php

declare(strict_types=1);

use uiawesome\html\helper\CSSClass;

$attributes = [
    'id' => 'main',
    'class' => 'layout',
];

CSSClass::add($attributes, ['layout--wide', 'is-active']);

// Override existing classes.
CSSClass::add($attributes, 'layout layout--compact', true);

// $attributes['class'] is now "layout layout--compact".
```

### Add utility classes with any character

HTML only forbids whitespace in a class name, so every other character is kept, and `Attributes::render()` encodes the
list.

```php
<?php

declare(strict_types=1);

use uiawesome\html\helper\{Attributes, CSSClass};

$attributes = [];

CSSClass::add($attributes, 'p-4 @md:flex [&>p]:mt-4');

echo '<div' . Attributes::render($attributes) . '>';
// <div class="p-4 @md:flex [&amp;&gt;p]:mt-4">
```

A string is a list of names. An enum or an item of an array is one name, and it throws `InvalidArgumentException` if it
contains whitespace, so a value such as `"btn-{$size}"` cannot add a second class. Pass a list as a string, not as an
array item.

### Validate a variant against an allow-list

`Validator::oneOf()` throws for a variant outside the list, so the class name is built only from an allowed value.

```php
<?php

declare(strict_types=1);

use uiawesome\html\helper\{CSSClass, Validator};

$attributes = ['class' => 'btn'];
$variant = 'primary';

Validator::oneOf(
    $variant,
    [
        'primary',
        'secondary',
        'ghost',
    ],
    'variant',
);
CSSClass::add(
    $attributes,
    "btn-{$variant}",
);

// $attributes['class'] is now "btn btn-primary".
```

## Encode

### Encode user input for HTML content

```php
<?php

declare(strict_types=1);

use uiawesome\html\helper\Encode;

$userInput = '<script>alert("xss")</script>';

echo '<p>' . Encode::content($userInput) . '</p>';
// <p>&lt;script&gt;alert("xss")&lt;/script&gt;</p>
```

### Encode a value for a quoted HTML attribute

```php
<?php

declare(strict_types=1);

use uiawesome\html\helper\Encode;

$value = 'O\'Reilly & <tag>';

echo '<input value="' . Encode::value($value) . '">';
// <input value="O&apos;Reilly &amp; &lt;tag&gt;">
```

### Control double-encoding for already-encoded values

```php
<?php

declare(strict_types=1);

use uiawesome\html\helper\Encode;

$alreadyEncoded = '&lt;b&gt;Hello&lt;/b&gt;';

echo Encode::content($alreadyEncoded, doubleEncode: false);
// &lt;b&gt;Hello&lt;/b&gt;
```

## Enum

### Normalize a single enum or string value

```php
<?php

declare(strict_types=1);

use uiawesome\html\helper\Enum;

$value = Enum::normalizeValue('primary');
// primary
```

### Normalize a mixed array

```php
<?php

declare(strict_types=1);

use uiawesome\html\helper\Enum;

$values = Enum::normalizeArray(['primary', 1, null, true]);
// ['primary', 1, null, true]
```

## Naming

### Build nested input names and deterministic IDs

```php
<?php

declare(strict_types=1);

use uiawesome\html\helper\Naming;

$name = Naming::generateInputName('User', 'profile[0][email]');
// User[profile][0][email]

$id = Naming::generateInputId('User', 'profile[0][email]');
// user-profile-0-email
```

### Generate an arrayable name for multi-value inputs

```php
<?php

declare(strict_types=1);

use uiawesome\html\helper\Naming;

$name = Naming::generateArrayableName('tags');
// tags[]
```

### Generate unique IDs for components

`Naming::generateId()` appends 16 random hexadecimal characters to the prefix. Pass the ID explicitly when the output
must be the same on every render, as in tests and cached fragments.

```php
<?php

declare(strict_types=1);

use uiawesome\html\helper\Naming;

$id = Naming::generateId('toast-');
// toast-9f86d081884c7d65
```

## Template

### Render a small input template

`Template::render()` does not encode token values. Encode before injecting values.

```php
<?php

declare(strict_types=1);

use uiawesome\html\helper\Encode;
use uiawesome\html\helper\Template;

$template = "<label for=\"{id}\">{label}</label>\n<input id=\"{id}\" name=\"{name}\" value=\"{value}\">";

$tokens = [
    '{id}' => 'user-email',
    '{name}' => 'User[email]',
    '{label}' => Encode::content('Email'),
    '{value}' => Encode::value('user@example.com'),
];

echo Template::render($template, $tokens);
```

## Validator

### Validate and format a variant value

```php
<?php

declare(strict_types=1);

use uiawesome\html\helper\Validator;

$size = 'md';

Validator::oneOf($size, ['sm', 'md', 'lg'], 'size');
```

### Validate an HTML keyword against a backed enum

HTML compares the keywords of an enumerated attribute without regard to ASCII letter case, and so does
`Validator::oneOfEnum()` for keywords that the enum declares in lowercase. The value is only checked: render it as given
or in lowercase. A keyword declared with an uppercase letter, such as `objectBoundingBox` in SVG, must match exactly.
Use `Validator::oneOf()` with the cases of the enum for an exact match of every keyword.

```php
<?php

declare(strict_types=1);

use uiawesome\html\helper\Validator;

enum Loading: string
{
    case EAGER = 'eager';
    case LAZY = 'lazy';
}

// Both pass; only the second one is an exact match.
Validator::oneOfEnum('LAZY', Loading::class, 'loading');
Validator::oneOf('lazy', Loading::cases(), 'loading');
```

### Validate integer-like values for pagination

```php
<?php

declare(strict_types=1);

use uiawesome\html\helper\Validator;

$page = $_GET['page'] ?? '1';

if (Validator::intLike($page, 1, 1000) === false) {
    throw new InvalidArgumentException(
        'Invalid page.',
    );
}

$pageNumber = (int) $page;
```

### Validate ratio/percent offsets for SVG gradients (`offsetLike()`)

`Validator::offsetLike()` accepts either ratio values (`0` to `1`) or percent strings (`0%` to `100%`).

```php
<?php

declare(strict_types=1);

use uiawesome\html\helper\{Attributes, Validator};

$offset = $_GET['offset'] ?? '50%';

if (Validator::offsetLike($offset) === false) {
    throw new InvalidArgumentException(
        'Invalid gradient offset.',
    );
}

echo '<stop' . Attributes::render(
    [
        'offset' => (string) $offset,
        'stop-color' => '#ff6600',
    ],
) . ' />';
// <stop offset="50%" stop-color="#ff6600" />
```

### Validate positive-like numeric values

```php
<?php

declare(strict_types=1);

use uiawesome\html\helper\Validator;

$opacity = '0.75';

if (Validator::positiveLike($opacity, 0.0, 1.0) === false) {
    throw new InvalidArgumentException('Invalid opacity.');
}
```

## Next steps

- 📖 [Readme](../README.md)
- 🧪 [Testing Guide](testing.md)
