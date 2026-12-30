<?php

declare(strict_types=1);

namespace uiawesome\html\helper\benchmarks\support;

use Closure;
use InvalidArgumentException;
use UnexpectedValueException;

use function array_column;
use function array_keys;
use function count;
use function in_array;
use function is_array;
use function is_string;
use function sprintf;
use function var_export;

/**
 * Deterministic inputs shared by the Tally and PHPBench suites.
 *
 * Every case is a batch of calls to one public helper, built from literals and fixed arithmetic, without randomness or
 * the clock, so each run measures the same work. The cases weigh the hot path of the consumer packages: rendering
 * attribute arrays, which every rendered tag goes through, followed by encoding, CSS class merging, attribute bag
 * updates and allow-list validation. `Naming::generateId()` has no case: its output is random.
 *
 * {@see cases()} is the only table of cases. The data and the calls live in one class for each helper, such as
 * {@see AttributesCases}: a method named after the case lists distinct inputs with the exact output each one must return,
 * and a method whose name starts with `run` makes one call for each input. To add a case, write its data method and add
 * its row to the table.
 *
 * The inputs are repeated so that the batch does enough work for a stable count. {@see verify()} runs the batch once,
 * outside the measured region, and compares every output, so a benchmark cannot silently measure an error path.
 * {@see unchecked()} gives the cases listed by {@see checksUtf8()} their own copy of every string, so that each call pays
 * for the UTF-8 check.
 *
 * @phpstan-type CaseRow array{Closure(): list<array{mixed, mixed}>, Closure(list<mixed>): list<mixed>, int}
 */
final class Corpus
{
    /**
     * Cases whose helpers check UTF-8 validity of their strings, so each call needs its own copy.
     *
     * @var list<string>
     */
    private const array UTF8_CHECKED = [
        'naming-input-name-id',
    ];

    /**
     * Table that {@see cases()} built, or `null` before its first call.
     *
     * @var array<string, CaseRow>|null
     */
    private static array|null $cases = null;

    /**
     * Builds the batch of a case: its distinct inputs, repeated.
     *
     * @param string $case Case name from {@see caseNames()}.
     *
     * @throws InvalidArgumentException if the name is unknown.
     *
     * @return list<mixed> Inputs, one per call.
     */
    public static function batch(string $case): array
    {
        [$pairs, , $repetitions] = self::definition($case);

        return self::repeat(array_column($pairs(), 0), $repetitions);
    }

    /**
     * Lists the cases.
     *
     * @return list<string> Names of the cases, in a stable order.
     */
    public static function caseNames(): array
    {
        return array_keys(self::cases());
    }

    /**
     * Returns whether the helpers of a case check UTF-8 validity of their strings, so each call needs its own copy.
     *
     * A successful UTF-8 check by PCRE marks the string instance, and later checks of that instance return at once. In
     * this package, the property of `Naming::generateInputName()` and `Naming::generateInputId()` is checked, and so is an
     * attribute name with a character outside ASCII, which no case has.
     *
     * @param string $case Case name from {@see caseNames()}.
     */
    public static function checksUtf8(string $case): bool
    {
        return in_array($case, self::UTF8_CHECKED, true);
    }

    /**
     * Runs the batch of a case through the public helpers.
     *
     * @param string $case Case name from {@see caseNames()}.
     * @param list<mixed> $batch Batch from {@see batch()} or {@see unchecked()}.
     *
     * @throws InvalidArgumentException if the name is unknown.
     *
     * @return list<mixed> Output of every call, in the order of the batch.
     */
    public static function run(string $case, array $batch): array
    {
        return self::definition($case)[1]($batch);
    }

    /**
     * Returns a copy of a batch whose strings no UTF-8 check has seen.
     *
     * Writing a byte back makes a new string instance; assignment, concatenation and `str_repeat()` can return the same
     * instance or keep the mark. Array keys, enums and objects are kept as they are.
     *
     * @param list<mixed> $batch Batch from {@see batch()}.
     *
     * @return list<mixed> Copy with the same values.
     */
    public static function unchecked(array $batch): array
    {
        foreach ($batch as $index => $input) {
            $batch[$index] = self::copyStrings($input);
        }

        return $batch;
    }

    /**
     * Checks that every call of the batch returns the output the case was written for.
     *
     * @param string $case Case name from {@see caseNames()}.
     * @param list<mixed> $batch Batch from {@see batch()}.
     *
     * @throws InvalidArgumentException if the name is unknown.
     * @throws UnexpectedValueException if an output differs from the expected one.
     */
    public static function verify(string $case, array $batch): void
    {
        [$pairs, , $repetitions] = self::definition($case);

        $expected = self::repeat(array_column($pairs(), 1), $repetitions);
        $actual = self::run($case, $batch);

        if ($actual === $expected) {
            return;
        }

        foreach ($expected as $index => $output) {
            $result = $actual[$index] ?? null;

            if ($result !== $output) {
                throw new UnexpectedValueException(
                    sprintf(
                        'Case "%s" call %d must return %s, got %s.',
                        $case,
                        $index,
                        var_export($output, true),
                        var_export($result, true),
                    ),
                );
            }
        }

        throw new UnexpectedValueException(
            sprintf(
                'Case "%s" must return %d outputs, got %d.',
                $case,
                count($expected),
                count($actual),
            ),
        );
    }

    /**
     * Returns the table of cases: the inputs with their expected outputs, the calls under measurement and the number of
     * repetitions of each one, keyed by its name.
     *
     * The table is built once, by the first call, which {@see batch()} makes before the measured region. {@see run()}
     * looks a case up inside that region, where creating the closures again would add their instructions and memory to
     * every count. No data is built until the first closure of a case is called.
     *
     * @return array<string, CaseRow>
     */
    private static function cases(): array
    {
        return self::$cases ??= [
            'attributes-typical-tags' => [
                AttributesCases::typicalTags(...),
                AttributesCases::runRender(...),
                25,
            ],
            'attributes-flat-one' => [
                AttributesCases::flatOne(...),
                AttributesCases::runRender(...),
                50,
            ],
            'attributes-flat-four' => [
                AttributesCases::flatFour(...),
                AttributesCases::runRender(...),
                40,
            ],
            'attributes-flat-eight' => [
                AttributesCases::flatEight(...),
                AttributesCases::runRender(...),
                30,
            ],
            'attributes-many' => [
                AttributesCases::many(...),
                AttributesCases::runRender(...),
                20,
            ],
            'attributes-class-array' => [
                AttributesCases::classArray(...),
                AttributesCases::runRender(...),
                50,
            ],
            'attributes-style-array' => [
                AttributesCases::styleArray(...),
                AttributesCases::runRender(...),
                50,
            ],
            'attributes-prefixed-arrays' => [
                AttributesCases::prefixedArrays(...),
                AttributesCases::runRender(...),
                40,
            ],
            'attributes-boolean-null' => [
                AttributesCases::booleanNull(...),
                AttributesCases::runRender(...),
                50,
            ],
            'attributes-enum-values' => [
                AttributesCases::enumValues(...),
                AttributesCases::runRender(...),
                50,
            ],
            'attributes-escaping' => [
                AttributesCases::escaping(...),
                AttributesCases::runRender(...),
                50,
            ],
            'attributes-multibyte' => [
                AttributesCases::multibyte(...),
                AttributesCases::runRender(...),
                40,
            ],
            'attributes-svg-path' => [
                AttributesCases::svgPath(...),
                AttributesCases::runRender(...),
                40,
            ],
            'attributes-normalize-raw' => [
                AttributesCases::normalizeRaw(...),
                AttributesCases::runNormalizeRaw(...),
                50,
            ],
            'attributes-normalize-raw-strings' => [
                AttributesCases::normalizeRawStrings(...),
                AttributesCases::runNormalizeRaw(...),
                50,
            ],
            'attributes-page' => [
                AttributesCases::page(...),
                AttributesCases::runRender(...),
                1,
            ],
            'attributes-page-tailwind' => [
                AttributesCases::pageTailwind(...),
                AttributesCases::runRender(...),
                1,
            ],
            'attribute-bag-builder' => [
                AttributeBagCases::builder(...),
                AttributeBagCases::runBuilder(...),
                50,
            ],
            'attribute-bag-set-many-replace' => [
                AttributeBagCases::setManyReplace(...),
                AttributeBagCases::runSetManyReplace(...),
                50,
            ],
            'attribute-bag-normalize-key' => [
                AttributeBagCases::normalizeKey(...),
                AttributeBagCases::runNormalizeKey(...),
                100,
            ],
            'css-class-add-string' => [
                CSSClassCases::addString(...),
                CSSClassCases::runAdd(...),
                50,
            ],
            'css-class-add-array' => [
                CSSClassCases::addArray(...),
                CSSClassCases::runAdd(...),
                50,
            ],
            'css-class-add-tailwind' => [
                CSSClassCases::addTailwind(...),
                CSSClassCases::runAdd(...),
                50,
            ],
            'css-class-add-fallback' => [
                CSSClassCases::addFallback(...),
                CSSClassCases::runAdd(...),
                50,
            ],
            'encode-content-short' => [
                EncodeCases::contentShort(...),
                EncodeCases::runContent(...),
                100,
            ],
            'encode-content-long' => [
                EncodeCases::contentLong(...),
                EncodeCases::runContent(...),
                4,
            ],
            'encode-value-short' => [
                EncodeCases::valueShort(...),
                EncodeCases::runValue(...),
                100,
            ],
            'encode-value-multibyte' => [
                EncodeCases::valueMultibyte(...),
                EncodeCases::runValue(...),
                100,
            ],
            'enum-normalize' => [
                EnumCases::normalize(...),
                EnumCases::runNormalize(...),
                50,
            ],
            'naming-input-name-id' => [
                NamingCases::inputNameId(...),
                NamingCases::runInputNameId(...),
                50,
            ],
            'naming-arrayable-name' => [
                NamingCases::arrayableName(...),
                NamingCases::runArrayableName(...),
                100,
            ],
            'template-element' => [
                TemplateCases::element(...),
                TemplateCases::runRender(...),
                100,
            ],
            'template-field' => [
                TemplateCases::field(...),
                TemplateCases::runRender(...),
                50,
            ],
            'validator-one-of' => [
                ValidatorCases::oneOf(...),
                ValidatorCases::runOneOf(...),
                50,
            ],
            'validator-one-of-empty-medium' => [
                ValidatorCases::oneOfEmptyMedium(...),
                ValidatorCases::runOneOf(...),
                50,
            ],
            'validator-one-of-empty-large' => [
                ValidatorCases::oneOfEmptyLarge(...),
                ValidatorCases::runOneOf(...),
                15,
            ],
            'validator-one-of-int-list' => [
                ValidatorCases::oneOfIntList(...),
                ValidatorCases::runOneOf(...),
                100,
            ],
            'validator-one-of-pure-enum' => [
                ValidatorCases::oneOfPureEnum(...),
                ValidatorCases::runOneOf(...),
                100,
            ],
            'validator-one-of-stringable-item' => [
                ValidatorCases::oneOfStringableItem(...),
                ValidatorCases::runOneOf(...),
                100,
            ],
            'validator-one-of-reject-small' => [
                ValidatorCases::oneOfRejectSmall(...),
                ValidatorCases::runOneOfReject(...),
                60,
            ],
            'validator-one-of-reject-medium' => [
                ValidatorCases::oneOfRejectMedium(...),
                ValidatorCases::runOneOfReject(...),
                40,
            ],
            'validator-one-of-reject-large' => [
                ValidatorCases::oneOfRejectLarge(...),
                ValidatorCases::runOneOfReject(...),
                12,
            ],
            'validator-one-of-enum' => [
                ValidatorCases::oneOfEnum(...),
                ValidatorCases::runOneOfEnum(...),
                100,
            ],
            'validator-one-of-enum-empty' => [
                ValidatorCases::oneOfEnumEmpty(...),
                ValidatorCases::runOneOfEnum(...),
                150,
            ],
            'validator-one-of-enum-instance' => [
                ValidatorCases::oneOfEnumInstance(...),
                ValidatorCases::runOneOfEnum(...),
                100,
            ],
            'validator-one-of-enum-stringable' => [
                ValidatorCases::oneOfEnumStringable(...),
                ValidatorCases::runOneOfEnum(...),
                150,
            ],
            'validator-one-of-enum-reject-medium' => [
                ValidatorCases::oneOfEnumRejectMedium(...),
                ValidatorCases::runOneOfEnumReject(...),
                15,
            ],
            'validator-one-of-enum-reject-large' => [
                ValidatorCases::oneOfEnumRejectLarge(...),
                ValidatorCases::runOneOfEnumReject(...),
                5,
            ],
            'validator-one-of-enum-reject-type' => [
                ValidatorCases::oneOfEnumRejectType(...),
                ValidatorCases::runOneOfEnumReject(...),
                8,
            ],
            'validator-numeric' => [
                ValidatorCases::numeric(...),
                ValidatorCases::runNumeric(...),
                50,
            ],
        ];
    }

    /**
     * Copies every non-empty string of a value, in nested arrays too, without making references.
     */
    private static function copyStrings(mixed $value): mixed
    {
        if (is_string($value) && $value !== '') {
            $copy = $value;
            $copy[0] = $value[0];

            return $copy;
        }

        if (is_array($value)) {
            foreach ($value as $key => $item) {
                $value[$key] = self::copyStrings($item);
            }
        }

        return $value;
    }

    /**
     * Returns the row of a case in the table.
     *
     * @param string $case Case name from {@see caseNames()}.
     *
     * @throws InvalidArgumentException if the name is unknown.
     *
     * @return CaseRow
     */
    private static function definition(string $case): array
    {
        return self::cases()[$case] ?? throw new InvalidArgumentException(
            sprintf('Unknown case "%s".', $case),
        );
    }

    /**
     * Repeats a list.
     *
     * @param list<mixed> $values Values to repeat.
     * @param int $times Number of repetitions.
     *
     * @return list<mixed>
     */
    private static function repeat(array $values, int $times): array
    {
        $repeated = [];

        for ($time = 0; $time < $times; ++$time) {
            foreach ($values as $value) {
                $repeated[] = $value;
            }
        }

        return $repeated;
    }
}
