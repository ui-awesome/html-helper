# Upgrade Guide

Each release lists first what every project has to do, then the cases that apply only to some projects. When upgrading
across several releases, apply them in order, oldest first.

## 0.9.0

### Every project (0.9.0)

1. Update the package and rename the namespace in the imports of the project, here in `src` and `tests`. Class names did
   not change.

   ```bash
   composer require ui-awesome/html-helper:^0.9
   find src tests -name '*.php' -exec perl -pi -e 's/UIAwesome\\Html\\Helper\\Exception/uiawesome\\html\\helper\\exception/g; s/UIAwesome\\Html\\Helper/uiawesome\\html\\helper/g' {} +
   ```

   | Before                              | After                               |
   | ----------------------------------- | ----------------------------------- |
   | `UIAwesome\Html\Helper\*`           | `uiawesome\html\helper\*`           |
   | `UIAwesome\Html\Helper\Exception\*` | `uiawesome\html\helper\exception\*` |

### Only if the project does one of these (0.9.0)

- **Passes an empty string for `alt`, `headers`, `href`, `lang`, `sandbox`, `value` or `xml:lang`.** It renders
  `name=""`. Pass `null` to omit the attribute. An empty string still omits any other attribute.
- **Passes a boolean for an `aria-*` attribute, `autocomplete`, `autocorrect`, `contenteditable`, `draggable`,
  `spellcheck`, `translate` or `writingsuggestions`.** It renders the keyword, such as `aria-expanded="false"` or
  `draggable="true"`. Pass `null` to omit the attribute.
- **Writes an attribute without a value as an empty string.** Pass `true`: `['download' => true, 'data-x' => true]`
  gives `download data-x`. Inside a `data` array, `true` is the text `true`.
- **Writes the same attribute in a group and under its full name**, such as `'aria' => ['label' => 'Close']` and
  `'aria-label'`. The one written last wins.
- **Reads or removes a group from an `AttributeBag`.** The bag stores full names: use `aria-label`, not `aria`. Setting
  a group keeps the attributes of the group that are already there.
- **Relies on the order of the attributes of an `AttributeBag`.** They render in the order in which they were set, after
  those with a priority.
- **Uses the `data-ng` group.** Write its attributes in the `data` group, `['data' => ['ng-model' => 'email']]`, or
  under their full names. The `ng` group stays.
- **Names a member of a group with the prefix of the group.** `['data' => ['data-id' => 1]]` gives `data-data-id="1"`.
  Only an event name that starts with `on` is kept.
- **Uses attribute names such as `@click`, `:class` or `xlink:href`.** They are rendered. An invalid name throws
  `InvalidArgumentException`, also with a `null` value: an empty name, a list entry without a name, `data-` alone, or a
  name with a space, a quote, `<`, `>`, `/` or `=`.
- **Uses class names such as `@md:flex`, `!mt-0` or `[&>p]:mt-4`.** `CSSClass::add()` keeps them.
- **Passes several class names in one array item**, such as `['btn btn-lg']`. It throws `InvalidArgumentException`. Pass
  `['btn', 'btn-lg']` or `'btn btn-lg'`. `true`, a float, a nested array and an object that is neither an enum nor
  `Stringable` throw too.
- **Needs `Validator::oneOfEnum()` to match the letter case.** It accepts another ASCII case for keywords declared in
  lowercase. Use `Validator::oneOf()` with the cases of the enum for an exact match.
- **Passes a property with a line break to `Naming::generateInputName()` or `Naming::generateInputId()`.** It throws
  `InvalidArgumentException`.
- **Renders a float under a full attribute name.** It is written as PHP casts it to a string: `0.1 + 0.2` gives `0.3`.

## 0.8.0

### Every project (0.8.0)

1. Upgrade PHP to `8.4` or later, then update the package. A project on PHP `8.3` stays on `0.7.9`.

   ```bash
   composer require ui-awesome/html-helper:^0.8
   ```

### Only if the project does one of these (0.8.0)

- **Imports a class of `UIAwesome\Html\Helper\Base`.** Use the class without the `Base` prefix, such as `Attributes` for
  `BaseAttributes`. The helpers are final and cannot be extended.
- **Calls `CSSClass::render()`.** Validate the value and format the class name:

  ```php
  // before
  $class = CSSClass::render($size, 'btn-%s', ['sm', 'md', 'lg']);

  // after
  Validator::oneOf($size, ['sm', 'md', 'lg'], 'class');

  $class = sprintf('btn-%s', Enum::normalizeValue($size));
  ```

- **Calls `LineBreakNormalizer::normalize()`.** Use `preg_replace('/\R{2,}/u', "\n", $content)`.
- **Calls `Naming::convertToPattern()`.** Write the value of the HTML `pattern` attribute directly, in JavaScript syntax
  and without delimiters or flags.
- **Calls `Naming::getShortNameClass()`.** Use `new ReflectionClass(User::class)->getShortName()`.
- **Uses the cases `INCORRECT_DELIMITER`, `INCORRECT_REGEXP` or `LENGTH_LESS_THAN_TWO` of `Exception\Message`.** They
  were removed.
- **Decodes HTML entities after `JSON.parse()` of an attribute value, or compares that markup in tests.** Remove the
  decoding and update the tests. Each string of the JSON is escaped once:

  ```php
  echo Attributes::render(['data' => ['product' => ['name' => 'Aeron "Remastered"']]]);

  // before
  //  data-product='{"name":"Aeron \u0026quot;Remastered\u0026quot;"}'

  // after
  //  data-product='{"name":"Aeron \u0022Remastered\u0022"}'
  ```

- **Checks the length of `Naming::generateId()` or orders elements by it.** It appends 16 random hexadecimal characters
  to the prefix, not 13, and no longer increases with time.
- **Compares the exception text for an unsupported value.** It names the type as `get_debug_type()` does, such as
  `'stdClass' given` instead of `'object' given`.

## 0.7.3

### Only if the project does one of these (0.7.3)

- **Calls `AttributeBag::merge()`.** Use `setMany()` to add attributes, or `replace()` to discard the previous bag.
- **Sets an attribute to `null` and expects it to stay in the bag.** `set()` and `setMany()` remove it.

## 0.7.2

### Only if the project does one of these (0.7.2)

- **Calls `Attributes::normalizeKey()` or `BaseAttributes::normalizeKey()`.** Call `AttributeBag::normalizeKey()` with
  the same arguments.

## 0.7.1

### Only if the project does one of these (0.7.1)

- **Passes a boolean inside an `aria`, `data`, `ng` or `on` group.** It renders the text `true` or `false`.

## 0.7.0

### Only if the project does one of these (0.7.0)

- **Calls `AttributeBag::add()`.** Call `AttributeBag::set()` with the same arguments.
- **Passes the `$boolToString` argument to `AttributeBag::set()`.** Remove it.

## 0.2.0

### Only if the project does one of these (0.2.0)

- **Imports `HTMLBuilder` or `Base\AbstractHTMLBuilder`.** Use `UIAwesome\Html\Core\Html` of `ui-awesome/html-core`.
