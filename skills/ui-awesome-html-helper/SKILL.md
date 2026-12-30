---
name: ui-awesome-html-helper
description: Use when rendering HTML attributes, encoding content, managing CSS classes, or composing form names and templates with ui-awesome/html-helper in PHP applications. Not for sanitizing untrusted HTML, validating URLs or scripts, or building tags and framework widgets.
license: BSD-3-Clause
metadata:
  guide: https://yii2-framework.github.io/docs/extensions/html-helper/
---

# Compose HTML with UI Awesome helpers

Use `uiawesome\html\helper` in framework-agnostic PHP code. The package requires PHP 8.4 and `mbstring`; installing this
skill does not install its runtime dependencies. Do not substitute Yii widget APIs for these helpers.

## Match the installed revision

In a package checkout, inspect `composer show --self --format=json`, current `HEAD`, and actual files. For an installed
package, resolve the configured vendor directory and read `composer/installed.php`: the package's `install_path`,
`pretty_version`, and selected `reference`. Compare `composer.lock`; it may not describe the installed files. For a
symlinked or modified checkout, actual files govern. Do not report uncommitted changes as a published revision. A
lockfile without installed files is not proof of runtime behavior.

Read only the relevant local `docs/` page and source/PHPDoc. Each helper is one final class with static methods in
`src/`; check that class before inventing a signature or quoting an output. When local guides are excluded from a
Composer archive, consult matching-revision sources at <https://github.com/ui-awesome/html-helper> or these hosted
Markdown pages after verifying their revision:

- [Installation](https://yii2-framework.github.io/docs/extensions/html-helper/installation/index.md).
- [Examples](https://yii2-framework.github.io/docs/extensions/html-helper/examples/index.md).
- [Testing](https://yii2-framework.github.io/docs/extensions/html-helper/testing/index.md).

If the documentation revision cannot be established, use installed source and report that limitation. Use the site index
only when the required page is unknown; do not load a complete API catalogue for a single helper.

## Select the operation and output context

- `Attributes::render()` serializes an attribute array for HTML. It handles class/style arrays and data/aria groups;
  inspect its normalization rules for special values. Keep encoding enabled when concatenating HTML strings.
- A nested array, such as `['data' => ['product' => [...]]]`, is rendered as JSON in a single-quoted attribute. Its
  strings are escaped once by the JSON encoder, so `JSON.parse()` of the DOM value returns the original data. Do not
  encode the strings before or decode entities after.
- For DOM/XML APIs that encode attribute values themselves, use `Attributes::normalizeAttributes(..., encode: false)`.
  Boolean attributes require presence handling; do not blindly pass booleans to `DOMElement::setAttribute()`.
- `Encode::content()` encodes HTML text, not quoted attributes. Its HTML5 flags do not encode quotes. `Encode::value()`
  also encodes both quote characters for quoted HTML attribute values.
- Neither encoding helper sanitizes arbitrary HTML, validates URL schemes, or makes JavaScript/CSS safe. Use trusted
  attribute names, because a valid name such as `onclick` is rendered whatever its source, and validate URL/event/style
  inputs for their destination. Do not treat an escaped `javascript:` URL or event-handler value as safe because it
  passed through attribute rendering.
- `Template::render()` substitutes tokens without encoding them. Encode each untrusted token for its final context
  before substitution. Its line-ending normalization and removal of empty lines are not an HTML sanitizer.

## Preserve helper contracts

- `Attributes::render()` emits attributes in the package's priority order (`class`, `id`, `name`, `type`, ...), not in
  insertion order. Assert against that order instead of reordering the input or the expected output.
- `Attributes::render()` omits `null`, `false` and an empty string. It renders the empty string only in `alt`,
  `headers`, `href`, `lang`, `sandbox`, `value` and `xml:lang`, where the HTML standard gives it a meaning. Pass `true`,
  not `''`, for an attribute without a value, such as `disabled`, `download` or `x-data`.
- `Attributes::render()` accepts every name that the HTML syntax allows, such as `@click`, `xlink:href` or
  `data-on:click`. An invalid name, a list entry without a name and a prefix alone (`data-`) throw
  `InvalidArgumentException`.
- Both `Encode` methods re-encode existing entities by default (`$doubleEncode = true`), so `&amp;` becomes `&amp;amp;`.
  Pass `false` only for content that is already encoded on purpose.
- `AttributeBag` modifies an array by reference. `set()` resolves a closure; `null`, including a closure returning
  `null`, removes the normalized key. `replace()` replaces the complete bag rather than merging it. A bag stores a group
  such as `['aria' => ['label' => 'Close']]` as `aria-label`, so read and remove attributes by their full names.
- `Attributes::merge()` joins attribute arrays: classes accumulate, the last value of any other attribute wins in
  whatever form it has, and `null` removes it. An empty string that wins is omitted when it renders, by the rule above.
  Use it instead of spreading arrays, which replaces the classes.
- A boolean in an `aria-*` attribute, or inside an `aria`, `data`, `data-ng`, `ng` or `on` array, is rendered as the
  text `true` or `false`, and so is one of those attributes in an `AttributeBag` or a merged array. Only
  `Attributes::render()` of `['data-active' => true]` under its full name gives a bare `data-active`. The enumerated
  attributes `autocomplete`, `autocorrect`, `contenteditable`, `draggable`, `spellcheck`, `translate` and
  `writingsuggestions` render the keyword of a boolean, such as `draggable="true"`. Inspect `normalizeKey()` separately
  from mutators: accepting a `Stringable` key there does not mean every method's key parameter accepts it.
- `CSSClass::add()` merges or replaces classes in the attribute bag. A string is a list of names; an enum and each array
  item is one name, and it throws `InvalidArgumentException` if it contains whitespace. Every other character is kept
  unencoded, so render the bag with `Attributes::render()`. To build a class name from a variant, call
  `Validator::oneOf()` on the variant first.
- `Naming` supplies nested input names and IDs without requiring a Yii model. `generateInputId()` is deterministic;
  `generateId()` appends 16 random hexadecimal characters, so set the ID explicitly when the output must not change.
- `Validator` methods differ: predicate methods return booleans, while allowed-value validation may throw.
  `Validator::oneOf()` returns for `null` and an empty string without testing membership; that is not a bug. The allowed
  list is still normalized first, so an invalid allowed item throws even then. `Validator::oneOfEnum()` takes a backed
  enum class instead of its cases, does not build that list, and ignores the ASCII letter case for keywords that the
  enum declares in lowercase, as HTML does. Use `oneOf()` with the cases for an exact match or a pure enum. Verify the
  installed signature, enum/Stringable normalization, bounds, and invalid-input behavior for the selected method.

## Verify the integration

Run PHP examples against the inspected package, asserting exact output for text, quotes, ampersands, existing entities,
booleans, and null removal as applicable. For DOM usage, inspect the serialized DOM rather than a pre-escaped input.
Test template tokens containing markup and preserve application-specific validation. Run the application's relevant
checks and distinguish an executed result from an untested snippet or a manually read skill from native activation.
