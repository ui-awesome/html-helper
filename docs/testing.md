# Testing

This package provides a consistent set of [Composer](https://getcomposer.org/) scripts for local validation.

Tool references:

- [Composer Require Checker](https://github.com/maglnet/ComposerRequireChecker) for dependency definition checks.
- [Easy Coding Standard (ECS)](https://github.com/easy-coding-standard/easy-coding-standard) for coding standards.
- [Infection](https://infection.github.io/) for mutation testing.
- [PHPBench](https://github.com/phpbench/phpbench) for wall-time benchmarks.
- [PHPStan](https://phpstan.org/) for static analysis.
- [PHPUnit](https://phpunit.de/) for unit tests.
- [Rector](https://github.com/rectorphp/rector) for automated refactoring.
- [Tally](https://github.com/phpstan/tally) for instruction-count benchmarks.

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

Both suites run the same deterministic corpus, defined once in `benchmarks/Support/Corpus.php`. Each of its 54 cases is
a batch of calls to one public helper, weighted towards attribute rendering: typical tags, tags with one, four and eight
flat attributes, a tag with many attributes, `class`, `style`, `data` and `aria` arrays, boolean, `null`, enum, escaped
and multibyte values, SVG paths, and pages of 1,000 tags with Bootstrap and Tailwind class lists. The other cases cover
encoding, CSS classes (including Tailwind lists and lists that need whitespace splitting), attribute bags, enum
normalization, naming, templates, line breaks and validation. Each case checks once, outside the measured code, that
every call returns its exact expected output. The benchmarks call only the public helpers, so the benchmarks of a change
also run on its base commit.

PCRE marks a string that passed the UTF-8 check of a pattern with the `u` modifier, so a call that received the same
string again would skip the check. `CSSClass::add()`, `Naming::generateInputName()` and `Naming::generateInputId()`
perform this check, so their cases give every call its own copy of the strings. Tally makes the copy while counting is
paused; PHPBench times it, which adds the same small cost to every run.

Tally (`benchmarks/Tally`, `tally.php`) counts instructions, estimated cycles and memory under Valgrind, so its numbers
do not depend on the load of the machine. It needs Linux on x86_64 or aarch64 with the `posix` extension.

```bash
composer tally
```

PHPBench (`benchmarks/PHPBench`, `phpbench.json`) measures wall time. Identical code can differ by several percent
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
as the expected numbers on the change, and count again; the run fails when a case does more work than the tolerance
allows (2 % instructions, 5 % cycles but at least 2,000, 5 % memory).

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
parent, and then the head commit on the same `ubuntu-24.04` runner with PHP 8.6, both with the benchmarks of the head
commit. Tally fails the job on a regression; PHPBench publishes its comparison in the job summary and only warns.

## Coding standards (ECS)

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

```bash
composer check-dependencies
```

## Mutation testing (Infection)

Run mutation testing.

```bash
composer mutation
```

Run mutation testing with static analysis enabled.

```bash
composer mutation-static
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

## Repository quality checks

CI runs actionlint, codespell, EditorConfig Checker, markdownlint-cli2, Prettier and yamllint through the shared
[yii2-framework/actions](https://github.com/yii2-framework/actions) quality workflow, with the configuration bundled in
that workflow. The repository's formatting rules stay in `.editorconfig`.

Make actionlint and ShellCheck available on `PATH` to lint workflows locally.

```bash
composer actionlint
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

[Back to documentation](../README.md#documentation) [Usage examples](examples.md)
