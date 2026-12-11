<!-- markdownlint-disable MD041 -->
<p align="center">
    <picture>
        <img src="https://raw.githubusercontent.com/ui-awesome/.github/refs/heads/main/logo/ui_awesome.png" alt="UI Awesome" width="25%">
    </picture>
    <h1 align="center">HTML Helper</h1>
    <br>
</p>
<!-- markdownlint-enable MD041 -->

<p align="center">
    <a href="https://github.com/ui-awesome/html-helper/actions/workflows/build.yml" target="_blank">
        <img src="https://img.shields.io/github/actions/workflow/status/ui-awesome/html-helper/build.yml?style=for-the-badge&label=PHPUnit&logo=github" alt="PHPUnit">
    </a>
    <a href="https://codecov.io/github/ui-awesome/html-helper" target="_blank">
        <img src="https://img.shields.io/codecov/c/github/ui-awesome/html-helper.svg?style=for-the-badge&logo=codecov&logoColor=white&label=Coverage" alt="Coverage">
    </a>
    <a href="https://dashboard.stryker-mutator.io/reports/github.com/ui-awesome/html-helper/main" target="_blank">
        <img src="https://img.shields.io/endpoint?style=for-the-badge&url=https%3A%2F%2Fbadge-api.stryker-mutator.io%2Fgithub.com%2Fui-awesome%2Fhtml-helper%2Fmain" alt="Mutation Testing">
    </a>
    <a href="https://github.com/ui-awesome/html-helper/actions/workflows/static.yml" target="_blank">
        <img src="https://img.shields.io/github/actions/workflow/status/ui-awesome/html-helper/static.yml?style=for-the-badge&label=PHPStan&logo=github" alt="PHPStan">
    </a>
</p>

<p align="center">
    <strong>Framework-independent helpers for HTML output in PHP</strong><br>
    <em>Render attributes, encode content, manage CSS classes, and normalize form names and templates.</em>
</p>

## Features

<picture>
    <source media="(min-width: 768px)" srcset="https://raw.githubusercontent.com/ui-awesome/html-helper/main/docs/svgs/features.svg">
    <img src="https://raw.githubusercontent.com/ui-awesome/html-helper/main/docs/svgs/features-mobile.svg" alt="Feature Overview" style="width: 100%;">
</picture>

## Quick start

### Installation

Install the package with Composer:

```bash
composer require ui-awesome/html-helper:^0.7
```

The package requires PHP 8.3 or later with the `mbstring` extension and has no other runtime dependencies.

### Usage

A sign-in form: the e-mail field is rendered again after a failed attempt, with the submitted value, an error message
and the classes of an invalid control.

```php
use UIAwesome\Html\Helper\{AttributeBag, Attributes, CSSClass, Encode, Naming, Template, Validator};

enum InputType: string
{
    case EMAIL = 'email';
    case TEXT = 'text';
}

$type = 'email';

// Throws InvalidArgumentException for a type outside the enum; `null` and an empty string pass.
Validator::oneOf($type, InputType::cases(), 'type');

$attributes = ['class' => 'form-control'];

// The bag is modified by reference. `null` removes the key instead of rendering an empty attribute.
AttributeBag::setMany(
    $attributes,
    [
        'type' => $type,
        'name' => Naming::generateInputName('SignIn', 'email'),
        'id' => Naming::generateInputId('SignIn', 'email'),
        'value' => 'ada "the countess" <ada@example.com>',
        'required' => true,
        'placeholder' => null,
    ],
);

// The prefix argument normalizes the key to `aria-describedby`.
AttributeBag::set($attributes, 'describedby', 'signin-email-error', 'aria-');

// Merges into the existing class instead of replacing it.
CSSClass::add($attributes, 'is-invalid');

// Template::render() substitutes tokens without encoding them, so each token is encoded for its own context:
// Encode::content() for text between tags, Attributes::render() for attribute values.
echo Template::render(
    "{label}\n{input}\n{error}",
    [
        '{label}' => '<label for="signin-email">' . Encode::content('E-mail & login') . '</label>',
        '{input}' => '<input' . Attributes::render($attributes) . '>',
        '{error}' => '<p id="signin-email-error">' . Encode::content('Use a <real> address.') . '</p>',
    ],
);
```

```html
<label for="signin-email">E-mail &amp; login</label>
<input class="form-control is-invalid" id="signin-email" name="SignIn[email]" type="email" value="ada &quot;the countess&quot; &lt;ada@example.com&gt;" required aria-describedby="signin-email-error">
<p id="signin-email-error">Use a &lt;real&gt; address.</p>
```

The attributes come out in the package's priority order (`class`, `id`, `name`, `type`, ...), not in insertion order,
and `required` renders as a bare boolean attribute.

The same helpers cover the other outcomes:

```php
// Text between tags keeps its quotes; a quoted attribute value has them encoded.
echo Encode::content('Tom & "Jerry"');
// Tom &amp; "Jerry"
echo Encode::value('Tom & "Jerry"');
// Tom &amp; &quot;Jerry&quot;

// Existing entities are encoded again by default; pass `false` only for content that is already encoded.
echo Encode::content('Tom &amp; Jerry');
// Tom &amp;amp; Jerry
echo Encode::content('Tom &amp; Jerry', false);
// Tom &amp; Jerry

// A variant is validated against its allow-list before it is formatted into a class name.
echo CSSClass::render('lg', 'btn-%s', ['sm', 'md', 'lg']);
// btn-lg

// DOM and XML APIs encode values themselves: normalize without encoding to avoid double escaping.
Attributes::normalizeAttributes(['title' => 'Tom & "Jerry"', 'data' => ['id' => 7]], encode: false);
// ['title' => 'Tom & "Jerry"', 'data-id' => '7']

// A value outside the allowed list throws InvalidArgumentException.
Validator::oneOf('range', InputType::cases(), 'type');

// For a backed enum, passing the enum class gives the same result without building the list of its cases.
Validator::oneOfEnum('email', InputType::class, 'type');

// Encoding is not sanitization: a `javascript:` URL is rendered as given. Validate URLs, event handlers and styles
// for their destination before rendering them.
echo Attributes::render(['href' => 'javascript:alert(1)']);
//  href="javascript:alert(1)"
```

The [usage examples](https://github.com/ui-awesome/html-helper/blob/main/docs/examples.md) cover each helper in turn,
including `Enum`, `Naming` patterns and IDs, `LineBreakNormalizer` and the numeric validators.

## Documentation

Practical guides for framework-independent HTML helpers and their development checks.

- 📚 [Installation guide](https://github.com/ui-awesome/html-helper/blob/main/docs/installation.md)
- 💡 [Usage examples](https://github.com/ui-awesome/html-helper/blob/main/docs/examples.md)
- 🧪 [Testing guide](https://github.com/ui-awesome/html-helper/blob/main/docs/testing.md)
- 🔄 [Upgrade guide](UPGRADE.md)

The guides and the [API reference](https://yii2-framework.github.io/docs/extensions/html-helper/reference/) generated
from the PHPDoc in `src/` are published at <https://yii2-framework.github.io/docs/extensions/html-helper/>.

## AI assistance

AI agents: read the [documentation index](https://yii2-framework.github.io/docs/llms.txt) and fetch the Markdown version
of a page by appending `index.md` to its URL. The
[AI agents guide](https://yii2-framework.github.io/docs/project/ai-agents/) covers skill installation, client setup and
verification.

- 🤖 [`ui-awesome-html-helper` skill](https://github.com/ui-awesome/html-helper/blob/main/docs/agents.md): attribute
  rendering, context-aware encoding, CSS classes, form naming and template composition.

If the hosted documentation is unavailable or does not match the installed version, use the installed source PHPDoc,
[repository guides](#documentation), [skill source](skills/ui-awesome-html-helper/SKILL.md), and
[changelog](CHANGELOG.md) for that revision. This package is framework-independent; no Yii application skill is
required.

## Package information

[![PHP](https://img.shields.io/badge/%3E%3D8.3-777BB4.svg?style=for-the-badge&logo=php&logoColor=white)](https://www.php.net/releases/8.3/en.php)
[![Latest Stable Version](https://img.shields.io/packagist/v/ui-awesome/html-helper.svg?style=for-the-badge&logo=packagist&logoColor=white&label=Stable)](https://packagist.org/packages/ui-awesome/html-helper)
[![Total Downloads](https://img.shields.io/packagist/dt/ui-awesome/html-helper.svg?style=for-the-badge&logo=composer&logoColor=white&label=Downloads)](https://packagist.org/packages/ui-awesome/html-helper)

## Project status

[![PHPStan Level Max](https://img.shields.io/badge/PHPStan-Level%20Max-4F5D95.svg?style=for-the-badge&logo=github&logoColor=white)](https://github.com/ui-awesome/html-helper/actions/workflows/static.yml)
[![Quality](https://img.shields.io/github/actions/workflow/status/ui-awesome/html-helper/quality.yml?style=for-the-badge&label=Quality&logo=github)](https://github.com/ui-awesome/html-helper/actions/workflows/quality.yml)
[![StyleCI](https://img.shields.io/badge/dynamic/xml?url=https%3A%2F%2Fgithub.styleci.io%2Frepos%2F767410135%2Fshield%3Fbranch%3Dmain&query=%2F%2F*%5Blocal-name%28%29%3D%27text%27%5D%5B2%5D&label=StyleCI&style=for-the-badge&logo=github&logoColor=white&color=4F5D95)](https://github.styleci.io/repos/767410135?branch=main)

## Security

[![OpenSSF Scorecard](https://api.scorecard.dev/projects/github.com/ui-awesome/html-helper/badge?style=for-the-badge)](https://scorecard.dev/viewer/?uri=github.com/ui-awesome/html-helper)
[![Zizmor](https://img.shields.io/github/actions/workflow/status/ui-awesome/html-helper/security.yml?style=for-the-badge&label=Zizmor&logo=github)](https://github.com/ui-awesome/html-helper/actions/workflows/security.yml)

## Benchmarks

[![Tally](https://img.shields.io/github/actions/workflow/status/ui-awesome/html-helper/benchmark.yml?style=for-the-badge&label=Tally&logo=github)](https://github.com/ui-awesome/html-helper/actions/workflows/benchmark.yml)
[![PHPBench](https://img.shields.io/github/actions/workflow/status/ui-awesome/html-helper/benchmark.yml?style=for-the-badge&label=PHPBench&logo=github)](https://github.com/ui-awesome/html-helper/actions/workflows/benchmark.yml)

## Built with AI

[![Built with Claude Code](https://img.shields.io/badge/Built%20with-Claude%20Code-D97757.svg?style=for-the-badge&logo=claude&logoColor=white)](https://claude.com/claude-code)
[![Built with Codex](https://img.shields.io/badge/Built%20with-Codex-10A37F.svg?style=for-the-badge&logo=openaigym&logoColor=white)](https://openai.com/codex)
[![Reviewed by CodeRabbit](https://img.shields.io/badge/Reviewed%20by-CodeRabbit-FF570A.svg?style=for-the-badge&logo=coderabbit&logoColor=white)](https://www.coderabbit.ai)

## Our social networks

[![Follow on X](https://img.shields.io/badge/-Follow%20on%20X-1DA1F2.svg?style=for-the-badge&logo=x&logoColor=white&labelColor=000000)](https://x.com/Terabytesoftw)
[![Follow on Facebook](https://img.shields.io/badge/-Follow%20on%20Facebook-1877F2.svg?style=for-the-badge&logo=facebook&logoColor=white&labelColor=000000)](https://www.facebook.com/wilmer.arambula.9)

## License

[![License](https://img.shields.io/badge/License-BSD--3--Clause-brightgreen.svg?style=for-the-badge&logo=opensourceinitiative&logoColor=white&labelColor=555555)](LICENSE)
