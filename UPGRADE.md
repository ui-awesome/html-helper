# Upgrade Guide

## 0.9.0

### Namespace

The namespaces and their directories are lowercase. Class names did not change.

| Before                              | After                               |
| ----------------------------------- | ----------------------------------- |
| `UIAwesome\Html\Helper\*`           | `uiawesome\html\helper\*`           |
| `UIAwesome\Html\Helper\Exception\*` | `uiawesome\html\helper\exception\*` |

Update the package and the imports of the project, here in `src` and `tests`:

```bash
composer require ui-awesome/html-helper:^0.9
grep -rlF --include='*.php' 'UIAwesome\Html\Helper\' src tests | xargs sed -i -e 's/UIAwesome\\Html\\Helper\\Exception\\/uiawesome\\html\\helper\\exception\\/g' -e 's/UIAwesome\\Html\\Helper\\/uiawesome\\html\\helper\\/g'
```

### Attribute values

`Attributes::render()` and `Attributes::normalizeAttributes()` changed for these values:

| Value                        | Before          | After                   | To keep the old output |
| ---------------------------- | --------------- | ----------------------- | ---------------------- |
| `['alt' => '']`              | omitted         | `alt=""`                | pass `null`            |
| `['aria-expanded' => true]`  | `aria-expanded` | `aria-expanded="true"`  | none: it was not valid |
| `['aria-expanded' => false]` | omitted         | `aria-expanded="false"` | pass `null`            |
| `['draggable' => true]`      | `draggable`     | `draggable="true"`      | none: it was not valid |
| `['draggable' => false]`     | omitted         | `draggable="false"`     | pass `null`            |
| `['class' => ['btn', null]]` | `class="btn "`  | `class="btn"`           | none                   |

`autocomplete`, `autocorrect`, `contenteditable`, `spellcheck`, `translate` and `writingsuggestions` change as
`draggable` does, each with its own keywords.

`headers`, `href`, `lang`, `sandbox`, `value` and `xml:lang` change as `alt` does, because the HTML standard gives their
empty string a meaning. An empty string still omits any other attribute, as `null` does.

Pass `true` for an attribute without a value, such as `download`, `disabled`, `x-data` or `data-x`:

```php
echo Attributes::render(['download' => true, 'data-x' => true]);
//  download data-x
```

Inside a `data` array, `true` is still the text `true`: `['data' => ['x' => true]]` gives `data-x="true"`. So is it in
an `AttributeBag` and in the result of `Attributes::merge()`.

### Groups of attributes

`['aria' => ['label' => 'Close']]` and `aria-label` are one attribute, and the last value wins. Before, the full name
always won. `AttributeBag` stores the full names, also for `data`, `data-ng`, `ng` and `on`:

```php
$attributes = [];

AttributeBag::set($attributes, 'aria', ['label' => 'Close']);

// Before
$attributes; // ['aria' => ['label' => 'Close']]

// After
$attributes; // ['aria-label' => 'Close']
```

- Read and remove such an attribute by its full name. `get()` and `remove()` find no `aria` in a bag.
- Setting a group keeps the attributes of the group that are already there. Before, it replaced them all.
- The attributes of a bag render in the order in which they were set, after those with a priority. Before, `data`,
  `style` and `aria` had an order of their own.

`Attributes::merge()` joins attribute arrays by the same rule. Classes accumulate and `null` removes an attribute.

### Attribute names

Every name that the HTML syntax allows is rendered, such as `@click`, `:class`, `xlink:href`, `data-on:click` or
`123-x`. Before, those names were dropped. An invalid name throws `InvalidArgumentException` instead of being dropped,
also when its value is `null`: an empty name, a list entry without a name, a prefix alone such as `data-`, and a name
with a space, a control character, a quote, `<`, `>`, `/` or `=`.

A numeric key in a `data`, `aria`, `data-ng`, `ng` or `on` array is rendered too: `['data' => [5 => 'x']]` gives
`data-5="x"`.

A member of such an array always gets the prefix of its group, in `Attributes::render()`, `Attributes::merge()` and
`AttributeBag`: `['data' => ['data-id' => 1]]` gives `data-data-id="1"`. Only an event name that already starts with
`on` is kept. A member that is named like a group and holds an array is that group:
`['data' => ['ng' => ['model' => 'email']]]` gives `data-ng-model="email"`, as `['data-ng' => ['model' => 'email']]`
does. Before, direct rendering wrote it as one JSON value.

### Class names

`CSSClass::add()` keeps every character except ASCII whitespace, which separates names. Nothing is dropped any more:

- Names such as `@md:flex`, `!mt-0`, `*:p-4` and `[&>p]:mt-4` are added. They are stored unencoded, so write the `class`
  value with `Attributes::render()` or `Encode::value()`.
- An integer, an integer-backed enum and a `Stringable` array item are added as text.
- An array item or an enum with whitespace throws `InvalidArgumentException`. Pass several names as separate items or as
  one string: `['btn', 'btn-lg']` or `'btn btn-lg'`, not `['btn btn-lg']`.
- `true`, a float, a nested array and an object that is neither an enum nor `Stringable` throw, also in the existing
  `class`. `null`, `false` and empty items are skipped.

### Keywords and form names

`Validator::oneOfEnum()` accepts another ASCII letter case for keywords that the enum declares in lowercase, so
`loading="LAZY"` passes. Use `Validator::oneOf()` with the cases of the enum where the match must be exact, as for SVG
attributes.

`Naming::generateInputName()` and `Naming::generateInputId()` throw for a property that contains a line break. Before,
they dropped a part of it.

## 0.8.0

### Every project (0.8.0)

The package requires PHP `8.4` or later. Upgrade PHP first, then update the package:

```bash
composer require ui-awesome/html-helper:^0.8
```

A project on PHP `8.3` stays on `0.7.9`. The methods that remain keep their signatures and their output, except for the
JSON attribute values, the identifiers and the exception text described below.

### Final helper classes

The namespace `UIAwesome\Html\Helper\Base` was removed. The final class of the same name without the `Base` prefix now
holds the code, with the same public methods except the ones listed under "Removed helpers":

```php
// Before
use UIAwesome\Html\Helper\Base\BaseAttributes;

echo BaseAttributes::render(['id' => 'main']);

// After
use UIAwesome\Html\Helper\Attributes;

echo Attributes::render(['id' => 'main']);
```

Code that already uses `AttributeBag`, `Attributes`, `CSSClass`, `Encode`, `Enum`, `Naming`, `Template` or `Validator`
needs no edits for this change. The helpers cannot be extended: a class that extended a `Base*` class must call the
final class instead.

### Removed helpers

`CSSClass::render()` was removed. Validate the value and format the class name:

```php
// Before
$class = CSSClass::render($size, 'btn-%s', ['sm', 'md', 'lg']);

// After
Validator::oneOf($size, ['sm', 'md', 'lg'], 'class');

$class = sprintf('btn-%s', Enum::normalizeValue($size));
```

`LineBreakNormalizer` was removed without a replacement. For valid UTF-8 text, this expression gives the same result:

```php
// Before
$text = LineBreakNormalizer::normalize($content);

// After
$text = preg_replace('/\R{2,}/u', "\n", $content);
```

`Naming::convertToPattern()` was removed without a replacement. Write the value of the HTML `pattern` attribute
directly, in JavaScript syntax and without delimiters or flags.

`Naming::getShortNameClass()` was removed without a replacement. For an existing class, use PHP reflection:

```php
// Before
$name = Naming::getShortNameClass(User::class, false);

// After
$name = new ReflectionClass(User::class)->getShortName();
```

The cases `INCORRECT_DELIMITER`, `INCORRECT_REGEXP` and `LENGTH_LESS_THAN_TWO` of `Exception\Message` were removed. Only
`Naming::convertToPattern()` used them.

### JSON attribute values

`Attributes::render()` and `Attributes::normalizeAttributes()` HTML-encoded the strings of an array before turning it
into JSON, so a script read `&quot;` where the array held a quote. Each string is now escaped once, and `JSON.parse()`
returns the original text:

```php
echo Attributes::render(['data' => ['product' => ['name' => 'Aeron "Remastered"']]]);

// Before
//  data-product='{"name":"Aeron \u0026quot;Remastered\u0026quot;"}'

// After
//  data-product='{"name":"Aeron \u0022Remastered\u0022"}'
```

Remove any code that decodes HTML entities after `JSON.parse()`: it would now change data that contains an entity as
text. Update tests that compare the old markup. Strings rendered directly, such as `title` or `data-name`, and the
output of `normalizeAttributes(..., encode: false)` did not change.

A `class` list is now encoded as a whole. Before, an array nested after the first class name produced unencoded quotes
that ended the attribute.

### Random identifiers

`Naming::generateId()` appends 16 random hexadecimal characters to the prefix instead of the 13 characters that
`uniqid()` derives from the clock. Update assertions and stored patterns that expect the old length:

```php
// Before
preg_match('/^id-[0-9a-f]{13}$/', Naming::generateId());

// After
preg_match('/^id-[0-9a-f]{16}$/', Naming::generateId());
```

Identifiers no longer increase with time, so they cannot be used to order elements.

### Exception text for unsupported values

The message for a value that is not an array, a scalar, `null` or an enum names the type as `get_debug_type()` does: the
class name for an object, and `resource (stream)` instead of `resource` for a stream.

```text
Before: Value should be of type 'array', 'scalar', 'null', or 'enum'; 'object' given.
After:  Value should be of type 'array', 'scalar', 'null', or 'enum'; 'stdClass' given.
```

It affects `Enum`, the attribute keys and values, and the allowed list of `Validator::oneOf()`. Tests that build the
message with `Message::VALUE_SHOULD_BE_ARRAY_SCALAR_NULL_ENUM->getMessage('object')` must pass the class name.

## 0.7.3

### Attribute bag updates

`AttributeBag::merge()` was removed. Use `setMany()` for additive updates or `replace()` when the previous bag must be
discarded.

```php
$attributes = ['class' => 'btn', 'disabled' => true];

AttributeBag::setMany(
    $attributes,
    [
        'id' => 'save-button',
        'disabled' => null,
    ],
);
```

`set()` and `setMany()` now remove an attribute when its resolved value is `null`. Code that relied on raw or
null-preserving merge behavior must keep that behavior explicit.

## 0.7.2

### Attribute key normalization

`BaseAttributes::normalizeKey()` and `Attributes::normalizeKey()` moved to `AttributeBag::normalizeKey()`:

```php
// Before
$key = Attributes::normalizeKey('label', 'aria-');

// After
$key = AttributeBag::normalizeKey('label', 'aria-');
```

`get()`, `remove()`, `set()`, and `setMany()` also accept an optional prefix.

## 0.7.1

### Prefixed boolean values

Boolean values in `aria-*`, `data-*`, `data-ng-*`, `ng-*`, and `on*` attributes are serialized as explicit `"true"` or
`"false"` strings.

```php
echo Attributes::render(
    [
        'aria' => ['expanded' => false],
        'data' => ['active' => true],
    ],
);
```

## 0.7.0

### Attribute bag setters

Replace `AttributeBag::add()` with `AttributeBag::set()`. The `$boolToString` argument was removed from `set()`:

```php
// Before
AttributeBag::add($attributes, 'id', 'submit-button');
AttributeBag::set($attributes, 'expanded', false, 'aria-', true);

// After
AttributeBag::set($attributes, 'id', 'submit-button');
AttributeBag::set($attributes, 'expanded', false, 'aria-');
```

Prefix expansion for `aria`, `data`, `data-ng`, `ng`, and `on` is handled by `Attributes::render()` and
`Attributes::normalizeAttributes()`.

## 0.2.0

`HTMLBuilder` and `Base\AbstractHTMLBuilder` moved to the core package. Replace helper builder imports with
`UIAwesome\Html\Core\Html`.
