<?php

declare(strict_types=1);

namespace UIAwesome\Html\Helper\Benchmarks\Tally;

use Tally\Attribute\{Before, DataProvider, Warmup};
use Tally\Meter;
use UIAwesome\Html\Helper\Benchmarks\Support\Corpus;

/**
 * Counts the work of every case of the shared corpus, each a batch of calls to one public helper.
 *
 * The cases listed by {@see Corpus::checksUtf8()} run their own copy of the batch from {@see Corpus::unchecked()} on
 * every call, so the count includes the UTF-8 check. The copy is made while the meter is paused, so neither its
 * instructions nor its memory count.
 *
 * {@see Corpus} for the cases, the code path each one stresses and the output each one must return.
 */
#[Warmup(1)]
final class HelperBench
{
    /**
     * @var list<mixed> Batch that {@see prepare()} built.
     */
    private array $batch = [];

    /**
     * Whether every call runs its own copy of the batch, so that the UTF-8 check is counted.
     */
    private bool $unchecked = false;

    /**
     * @param Meter $meter Meter that pauses the count while the batch is copied.
     */
    public function __construct(private readonly Meter $meter) {}

    /**
     * Runs the batch of a case.
     *
     * @param string $case Name of the case that {@see prepare()} built.
     *
     * @return list<mixed> Output of every call.
     */
    #[DataProvider('cases')]
    public function benchCase(string $case): array
    {
        if ($this->unchecked === false) {
            return Corpus::run($case, $this->batch);
        }

        $this->meter->pause();

        $batch = Corpus::unchecked($this->batch);

        $this->meter->resume();

        return Corpus::run($case, $batch);
    }

    /**
     * Provides every case of the corpus, keyed by name.
     *
     * @phpstan-return iterable<string, array{string}>
     */
    public static function cases(): iterable
    {
        foreach (Corpus::caseNames() as $name) {
            yield $name => [$name];
        }
    }

    /**
     * Builds the batch outside the counted region and checks that every call returns its expected output.
     *
     * @param string $case Name of the case to build.
     */
    #[Before]
    public function prepare(string $case): void
    {
        $this->batch = Corpus::batch($case);
        $this->unchecked = Corpus::checksUtf8($case);

        Corpus::verify($case, $this->batch);
    }
}
