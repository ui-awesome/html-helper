<?php

declare(strict_types=1);

namespace UIAwesome\Html\Helper\Benchmarks\PHPBench;

use Generator;
use PhpBench\Attributes\{Assert, BeforeMethods, Iterations, ParamProviders, Revs, Warmup};
use UIAwesome\Html\Helper\Benchmarks\Support\Corpus;

use function array_diff;

/**
 * Measures the wall time of every case of the shared corpus, each a batch of calls to one public helper.
 *
 * The cases of a millisecond or more per batch run with fewer revolutions, so that each iteration takes a comparable
 * time. The cases listed by {@see Corpus::checksUtf8()} run their own copy of the batch from {@see Corpus::unchecked()}
 * in every revolution, so the time includes the UTF-8 check and one copy of the strings, the same in every run. The
 * assertions compare a run with a stored baseline (`--ref`) and pass when there is none.
 *
 * {@see Corpus} for the cases, the code path each one stresses and the output each one must return.
 */
#[Assert('mode(variant.time.avg) <= mode(baseline.time.avg) +/- 20%')]
#[Assert('mode(variant.mem.peak) <= mode(baseline.mem.peak) +/- 10%')]
#[BeforeMethods('prepare')]
#[Iterations(5)]
#[Warmup(1)]
final class HelperBench
{
    /**
     * Cases that take a millisecond or more per batch.
     */
    private const array LARGE = [
        'attributes-page',
        'attributes-page-tailwind',
    ];

    /**
     * @var list<mixed> Batch that {@see prepare()} built.
     */
    private array $batch = [];

    /**
     * Name of the case that {@see prepare()} built.
     */
    private string $case = '';

    /**
     * Whether every revolution runs its own copy of the batch, so that the UTF-8 check is measured.
     */
    private bool $unchecked = false;

    /**
     * Runs the batch of a case that takes a millisecond or more.
     */
    #[ParamProviders('provideLargeCases')]
    #[Revs(10)]
    public function benchCaseLarge(): void
    {
        Corpus::run($this->case, $this->unchecked ? Corpus::unchecked($this->batch) : $this->batch);
    }

    /**
     * Runs the batch of a case that takes less than a millisecond.
     */
    #[ParamProviders('provideSmallCases')]
    #[Revs(100)]
    public function benchCaseSmall(): void
    {
        Corpus::run($this->case, $this->unchecked ? Corpus::unchecked($this->batch) : $this->batch);
    }

    /**
     * Builds the batch outside the measured region and checks that every call returns its expected output.
     *
     * @param array{case: string} $params Parameter set of the subject.
     */
    public function prepare(array $params): void
    {
        $this->case = $params['case'];

        $this->batch = Corpus::batch($this->case);
        $this->unchecked = Corpus::checksUtf8($this->case);

        Corpus::verify($this->case, $this->batch);
    }

    /**
     * Provides the cases listed in {@see LARGE}, keyed by name.
     *
     * @phpstan-return Generator<string, array{case: string}>
     */
    public function provideLargeCases(): Generator
    {
        foreach (self::LARGE as $name) {
            yield $name => ['case' => $name];
        }
    }

    /**
     * Provides every case that {@see LARGE} does not list, keyed by name.
     *
     * @phpstan-return Generator<string, array{case: string}>
     */
    public function provideSmallCases(): Generator
    {
        foreach (array_diff(Corpus::caseNames(), self::LARGE) as $name) {
            yield $name => ['case' => $name];
        }
    }
}
