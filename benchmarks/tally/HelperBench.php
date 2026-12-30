<?php

declare(strict_types=1);

namespace uiawesome\html\helper\benchmarks\tally;

use Tally\Attribute\{Before, DataProvider, Warmup};
use Tally\Meter;
use uiawesome\html\helper\benchmarks\support\{Corpus, FloorTolerance};

/**
 * Counts the work of every case of the shared corpus, each a batch of calls to one public helper.
 *
 * The cases listed by {@see Corpus::checksUtf8()} run their own copy of the batch from {@see Corpus::unchecked()} on
 * every call, so the count includes the UTF-8 check. The copy is made while the meter is paused, so neither its
 * instructions nor its memory count.
 *
 * {@see Corpus} for the cases, the code path each one stresses and the output each one must return.
 * {@see FloorTolerance} for the allowed difference. The shares are the ones Tally applies by default: runs of the same
 * files count the same, and the same work loaded from other files, which only moves the memory layout, changed up to
 * 1.3 % of the instructions and 1.9 % of the cycles. Cycles have no floor, because 5 % of the smallest case is already
 * 10,000 cycles.
 *
 * Memory has a floor of 512 bytes, which exceeds the share only in the cases below 10 KiB. One more closure in a call
 * adds 400 bytes whatever the input, 12 % of the smallest case, and passes. A second copy of a list of 22 allowed values
 * adds 700 bytes, grows with the list, and still fails.
 *
 * A change that costs more by a technical decision is absorbed here, by raising the value it moves and stating the
 * reason next to it.
 */
#[FloorTolerance(instructions: 0.02, cycles: 0.05, memory: 0.05, cyclesAtLeast: 0, memoryAtLeast: 512)]
#[Warmup(1)]
final class HelperBench
{
    /**
     * Batch that {@see prepare()} built.
     *
     * @var list<mixed>
     */
    private array $batch = [];
    /**
     * Whether every call runs its own copy of the batch, so that the UTF-8 check is counted.
     */
    private bool $unchecked = false;

    /**
     * Creates the benchmark without a batch, which {@see prepare()} builds for each case.
     *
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
