# Testing

This package provides a consistent set of [Composer](https://getcomposer.org/) scripts for local validation.

Tool references:

- [Actionlint](https://github.com/rhysd/actionlint) for GitHub Actions workflow linting.
- [Codespell](https://github.com/codespell-project/codespell) for spelling checks.
- [Composer Require Checker](https://github.com/maglnet/ComposerRequireChecker) for dependency definition checks.
- [Easy Coding Standard (ECS)](https://github.com/easy-coding-standard/easy-coding-standard) for coding standards.
- [EditorConfig Checker](https://github.com/editorconfig-checker/editorconfig-checker) for EditorConfig compliance.
- [Gitleaks](https://github.com/gitleaks/gitleaks) for secret scanning.
- [Infection](https://infection.github.io/) for mutation testing.
- [Markdownlint-cli2](https://github.com/DavidAnson/markdownlint-cli2) for Markdown linting.
- [PHPBench](https://github.com/phpbench/phpbench) for wall-time benchmarks.
- [PHPStan](https://phpstan.org/) for static analysis.
- [PHPUnit](https://phpunit.de/) for unit tests.
- [Prettier](https://prettier.io/) for Markdown and YAML formatting checks.
- [Rector](https://github.com/rectorphp/rector) for automated refactoring.
- [Tally](https://github.com/phpstan/tally) for instruction-count benchmarks.
- [Yamllint](https://github.com/adrienverge/yamllint) for YAML linting.
- [Zizmor](https://github.com/zizmorcore/zizmor) for GitHub Actions security audits.

## Automated refactoring (Rector)

Run Rector to apply automated code refactoring. This command modifies files.

```bash
composer rector
```

Preview the refactoring without modifying files.

```bash
composer rector-check
```

## Benchmarks (Tally and PHPBench)

Both suites run the same deterministic corpus, defined once under `benchmarks/support`. Each of its 50 cases is a batch
of calls to one public helper, weighted towards attribute rendering: typical tags, tags with one, four and eight flat
attributes, a tag with many attributes, `class`, `style`, `data` and `aria` arrays, boolean, `null`, enum, escaped and
multibyte values, SVG paths, and pages of 1,000 tags with Bootstrap and Tailwind class lists. The other cases cover
encoding, CSS classes (including Tailwind lists and lists that need whitespace splitting), attribute bags, enum
normalization, naming, templates and validation. Each case checks once, outside the measured code, that every call
returns its exact expected output. The benchmarks call only the public helpers, so the benchmarks of a change also run
on its base commit.

`Corpus::cases()` is the only table of cases: each row maps a name to its data, its calls and its number of repetitions.
The data and the calls live in one class for each helper, such as `AttributesCases` or `ValidatorCases`. To add a case,
write a method that returns its inputs with their expected outputs, and add its row to the table.

```php
'attributes-flat-one' => [
    AttributesCases::flatOne(...),
    AttributesCases::runRender(...),
    50,
],
```

PCRE marks a string that passed the UTF-8 check of a pattern with the `u` modifier, so a call that received the same
string again would skip the check. `Naming::generateInputName()` and `Naming::generateInputId()` perform this check, so
their case gives every call its own copy of the strings. Tally makes the copy while counting is paused; PHPBench times
it, which adds the same small cost to every run.

Tally (`benchmarks/tally`, `tally.php`) counts instructions, estimated cycles and memory under Valgrind, so its numbers
do not depend on the load of the machine. It needs Linux on x86_64 or aarch64 with the `posix` extension.

```bash
composer tally
```

PHPBench (`benchmarks/phpbench`, `phpbench.json`) measures wall time. Identical code can differ by several percent
between runs, so its comparison only reveals large regressions.

```bash
composer phpbench
```

Both configurations enable OPcache in shared memory, disable JIT and turn off an OPcache file cache configured in the
local `php.ini`, so local runs follow the same rules as CI. Results stay in the ignored `runtime/` directory.

### Comparing a change with its base

Store a baseline on the base commit, then switch to the change and compare. The PHPBench comparison fails with exit code
2 when the mode time grows by more than 20 % or the peak memory by more than 10 %.

```bash
composer phpbench-baseline
# Switch to the change.
composer phpbench-compare
```

Tally compares counts with expected numbers written into the benchmarks. Keep the results of the base commit, write them
as the expected numbers on the change, and count again; the run fails when a case does more work than the tolerance of
`HelperBench` allows: 2 % instructions, 5 % cycles, and 5 % memory but at least 512 bytes. The floor keeps a small fixed
cost from failing the cases that use a few kibibytes.

```bash
composer tally-baseline
# Switch to the change.
vendor/bin/tally accept runtime/tally/baseline
composer tally
```

`tally accept` adds `#[ExpectedFor]` attributes to the benchmark files. Discard those edits after comparing: the
repository commits no expected numbers, because counts depend on the PHP build, its settings and the system libraries,
and do not transfer from one machine to another.

### Benchmarks in CI

The `benchmark` workflow runs both suites on pushes and pull requests that change code or benchmark configuration,
through the shared `tally.yml` and `phpbench.yml` workflows of
[yii2-framework/actions](https://github.com/yii2-framework/actions). Each job measures the base commit, the first
parent, and then the head commit on the same `ubuntu-24.04` runner with PHP `8.6`, both with the benchmarks of the head
commit. Tally fails the job on a regression; PHPBench publishes its comparison in the job summary and only warns.

A case whose expected output changed fails the output check on the base commit, so the job reports it as new instead of
comparing it. Such a change is compared by hand, as the [benchmark guide](benchmark.md) does for a release.

## Coding standards (ECS)

ECS uses PER Coding Style and the PHP `8.4` rules from `php-forge/coding-standard`. StyleCI uses the `.styleci.yml` that
the same package distributes.

Check coding standards without modifying files.

```bash
composer ecs-check
```

Apply coding standard fixes. Review the changes before keeping them.

```bash
composer ecs
```

## Dependency definition check

Verify that runtime dependencies are correctly declared in `composer.json`.

CI installs Composer Require Checker as a separate tool. Install it once to run the check locally.

```bash
composer global require maglnet/composer-require-checker
composer check-dependencies
```

## Mutation testing (Infection)

Run mutation testing.

```bash
composer mutation
```

Run mutation testing with PHPStan static analysis enabled.

```bash
composer mutation-static
```

Thresholds, thread count and memory options live in `infection.json5`. CI enforces the same thresholds.

## Repository quality checks

CI runs actionlint, codespell, EditorConfig Checker, markdownlint-cli2, Prettier and yamllint through the shared
[yii2-framework/actions](https://github.com/yii2-framework/actions) quality workflow, at the version pinned in
`.github/workflows/quality.yml`. Each tool uses the default configuration stored beside its action in that repository.

`.editorconfig` covers charset, line endings, indentation and trailing whitespace only. Prettier takes the remaining
rules from the shared
[`actions/prettier/quality.json`](https://github.com/yii2-framework/actions/blob/main/actions/prettier/quality.json):
Markdown wraps prose at 120 columns (`proseWrap: always`), and `CHANGELOG.md` keeps its line breaks. To check formatting
before pushing, pass a copy of that file to Prettier.

```bash
prettier --check --config /path/to/quality.json '**/*.md' '**/*.{yml,yaml}'
```

Make actionlint and ShellCheck available on `PATH` to lint workflows locally.

```bash
composer actionlint
```

## Static analysis (PHPStan)

Run static analysis.

```bash
composer static
```

## Unit tests (PHPUnit)

Run the full test suite.

```bash
composer tests
```

## Workflow security checks

CI runs zizmor and Gitleaks through the shared security workflow. Gitleaks uses its default rules. The Gitleaks scan
requires `GITLEAKS_LICENSE` in the workflow.

Make zizmor available on `PATH` to audit the workflows locally with the same pedantic persona.

```bash
composer zizmor
```

Zizmor needs GitHub API access for its online audits. Use the offline flag to run without API access.

```bash
composer zizmor -- --offline
```

Report hosted CI execution and its PHP/OS matrix separately from these local commands. Keep generated maintainer reports
in ignored `internal/`.

## Passing extra arguments

Composer scripts support forwarding additional arguments using `--`.

Run PHPUnit with code coverage report generation.

```bash
composer tests -- --coverage-html code_coverage
```

Run PHPStan with a different memory limit.

```bash
composer static -- --memory-limit=512M
```

[Back to documentation](../README.md#documentation)
