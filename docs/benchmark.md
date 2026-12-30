# Benchmark

On 30 December 2026 we compared version `0.9.0` of the helpers with version `0.8.0` on one desktop. The results describe
these inputs on this machine. They are not a comparison with other libraries.

## Results

All 50 cases of the suite ran in both versions. In the 45 cases that return the same output, `0.9.0` executes between
13.0% fewer and 1.7% more instructions than `0.8.0`. No case is more than 2% above `0.8.0`, the limit that the `tally`
job enforces on every pull request.

Instructions are counted by [Tally](https://github.com/phpstan/tally) under Valgrind. The same code gives the same count
in every run, so a difference of a fraction of one percent is real. Time is the mode of ten iterations in
[PHPBench](https://github.com/phpbench/phpbench), in **microseconds** for the whole batch. Its relative standard
deviation was between 0.3% and 5.3% in these runs, so a time difference below about 3% is noise. Memory is the peak heap
that Tally reports.

| Case                                  | Inputs | Instr. before | Instr. after | Instr. | µs before | µs after |   Time | Memory |
| ------------------------------------- | -----: | ------------: | -----------: | -----: | --------: | -------: | -----: | -----: |
| `attribute-bag-builder`               |    150 |       2.330 M |      2.370 M |  +1.7% |     201.0 |    211.1 |  +5.0% |  +0.0% |
| `attribute-bag-normalize-key`         |    600 |       703.2 K |      702.4 K |  -0.1% |      55.2 |     56.4 |  +2.2% |  +0.0% |
| `attribute-bag-set-many-replace`      |    100 |       1.268 M |      1.290 M |  +1.7% |     103.4 |    107.7 |  +4.2% |  +0.0% |
| `attributes-boolean-null`             |    200 |       2.763 M |      3.331 M | +20.6% |     254.5 |    315.5 | +24.0% | +30.0% |
| `attributes-class-array`              |    200 |       3.809 M |      3.313 M | -13.0% |     370.7 |    328.7 | -11.3% |  -0.5% |
| `attributes-enum-values`              |    200 |       3.776 M |      3.762 M |  -0.4% |     382.9 |    392.3 |  +2.5% |  +0.0% |
| `attributes-escaping`                 |    200 |       2.303 M |      2.290 M |  -0.6% |     213.3 |    211.6 |  -0.8% |  +0.0% |
| `attributes-flat-eight`               |    120 |       4.087 M |      3.990 M |  -2.4% |     370.9 |    354.0 |  -4.6% |  +0.0% |
| `attributes-flat-four`                |    240 |       4.420 M |      4.345 M |  -1.7% |     415.9 |    401.4 |  -3.5% |  +0.0% |
| `attributes-flat-one`                 |    400 |       1.844 M |      1.810 M |  -1.8% |     184.6 |    170.6 |  -7.6% |  +0.0% |
| `attributes-many`                     |     20 |       3.365 M |      3.227 M |  -4.1% |     293.6 |    283.6 |  -3.4% |  -0.6% |
| `attributes-multibyte`                |    200 |       5.485 M |      5.472 M |  -0.2% |     478.5 |    477.7 |  -0.2% |  +0.0% |
| `attributes-normalize-raw`            |    150 |       3.323 M |      3.154 M |  -5.1% |     345.5 |    335.3 |  -2.9% |  -2.3% |
| `attributes-normalize-raw-strings`    |    200 |       1.965 M |      1.931 M |  -1.7% |     169.6 |    163.4 |  -3.6% |  +0.0% |
| `attributes-page`                     |   1000 |      22.170 M |     21.330 M |  -3.8% |   2,276.8 |  2,125.4 |  -6.7% |  +0.0% |
| `attributes-page-tailwind`            |   1000 |      28.650 M |     27.440 M |  -4.2% |   2,747.5 |  2,569.9 |  -6.5% |  +0.0% |
| `attributes-prefixed-arrays`          |    200 |       5.335 M |      5.333 M |  -0.0% |     552.9 |    561.4 |  +1.5% |  +0.0% |
| `attributes-style-array`              |    200 |       3.352 M |      3.187 M |  -4.9% |     319.0 |    302.6 |  -5.1% |  +0.0% |
| `attributes-svg-path`                 |    160 |       5.330 M |      5.191 M |  -2.6% |     449.8 |    427.4 |  -5.0% |  +0.0% |
| `attributes-typical-tags`             |    200 |       4.107 M |      4.073 M |  -0.8% |     391.6 |    381.3 |  -2.6% |  -0.0% |
| `css-class-add-array`                 |    250 |       2.522 M |      1.952 M | -22.6% |     236.9 |    193.7 | -18.2% |  +2.9% |
| `css-class-add-fallback`              |    250 |       4.391 M |      2.129 M | -51.5% |     372.4 |    190.0 | -49.0% |  +1.2% |
| `css-class-add-string`                |    350 |       2.769 M |      2.057 M | -25.7% |     256.8 |    197.1 | -23.3% |  +1.1% |
| `css-class-add-tailwind`              |    300 |       3.254 M |      3.197 M |  -1.8% |     276.8 |    277.3 |  +0.2% |  +0.0% |
| `encode-content-long`                 |      8 |       5.923 M |      5.923 M |  +0.0% |     395.9 |    395.6 |  -0.1% |  +0.0% |
| `encode-content-short`                |    700 |       1.493 M |      1.502 M |  +0.6% |     104.4 |    104.3 |  -0.1% |  +0.0% |
| `encode-value-multibyte`              |    500 |       1.093 M |      1.094 M |  +0.1% |      76.9 |     77.7 |  +1.1% |  +0.0% |
| `encode-value-short`                  |    800 |       1.407 M |      1.416 M |  +0.6% |     103.4 |    104.6 |  +1.2% |  +0.0% |
| `enum-normalize`                      |    100 |       2.642 M |      2.642 M |  +0.0% |     206.5 |    206.6 |  +0.1% |  +0.0% |
| `naming-arrayable-name`               |    300 |       184.7 K |      184.8 K |  +0.1% |      12.9 |     13.0 |  +1.2% |  +0.0% |
| `naming-input-name-id`                |    350 |       4.699 M |      4.683 M |  -0.3% |     536.2 |    540.7 |  +0.8% |  +0.0% |
| `template-element`                    |    300 |       2.242 M |      2.241 M |  -0.0% |     199.1 |    200.8 |  +0.9% |  +0.0% |
| `template-field`                      |    100 |       1.593 M |      1.593 M |  +0.0% |     135.3 |    136.7 |  +1.0% |  +0.0% |
| `validator-numeric`                   |    500 |       2.684 M |      2.685 M |  +0.0% |     255.2 |    247.4 |  -3.1% |  +0.0% |
| `validator-one-of`                    |    450 |       2.354 M |      2.355 M |  +0.0% |     177.3 |    180.7 |  +1.9% |  +0.0% |
| `validator-one-of-empty-large`        |     30 |       797.1 K |      797.1 K |  +0.0% |      55.1 |     56.2 |  +2.0% |  +0.0% |
| `validator-one-of-empty-medium`       |    100 |       708.2 K |      708.2 K |  +0.0% |      47.1 |     49.5 |  +5.1% |  +0.0% |
| `validator-one-of-enum`               |    700 |       883.6 K |      887.0 K |  +0.4% |      72.8 |     74.0 |  +1.6% |  +0.0% |
| `validator-one-of-enum-empty`         |    600 |       600.0 K |      600.0 K |  +0.0% |      43.8 |     44.7 |  +1.9% |  +0.0% |
| `validator-one-of-enum-instance`      |    400 |       730.2 K |      732.2 K |  +0.3% |      57.1 |     58.5 |  +2.5% |  +0.0% |
| `validator-one-of-enum-reject-large`  |      5 |       576.2 K |      578.7 K |  +0.4% |      42.5 |     43.3 |  +1.8% |  -0.1% |
| `validator-one-of-enum-reject-medium` |     15 |       586.0 K |      593.4 K |  +1.3% |      43.8 |     45.3 |  +3.4% |  -0.1% |
| `validator-one-of-enum-reject-type`   |     16 |       735.2 K |      735.4 K |  +0.0% |      53.2 |     52.9 |  -0.5% |  -0.0% |
| `validator-one-of-enum-stringable`    |    300 |       631.8 K |      633.3 K |  +0.2% |      50.2 |     50.9 |  +1.4% |  +0.0% |
| `validator-one-of-int-list`           |    300 |       1.471 M |      1.471 M |  +0.0% |     111.6 |    112.9 |  +1.2% |  +0.0% |
| `validator-one-of-pure-enum`          |    300 |       1.007 M |      1.007 M |  +0.0% |      77.6 |     78.8 |  +1.6% |  +0.0% |
| `validator-one-of-reject-large`       |     12 |       1.646 M |      1.646 M |  +0.0% |     125.0 |    126.4 |  +1.1% |  -0.1% |
| `validator-one-of-reject-medium`      |     40 |       1.746 M |      1.746 M |  +0.0% |     132.8 |    135.7 |  +2.2% |  -0.1% |
| `validator-one-of-reject-small`       |     60 |       1.215 M |      1.215 M |  +0.0% |      90.4 |     90.8 |  +0.4% |  -0.1% |
| `validator-one-of-stringable-item`    |    200 |       922.7 K |      923.9 K |  +0.1% |      73.4 |     75.5 |  +2.9% |  +0.0% |

### Cases whose output changed

Five cases do other work in `0.9.0` because the output is different, so their numbers are not a comparison of the same
work:

- `attributes-boolean-null` renders more attributes: an empty `value` is written as `value=""`, and names such as
  `@click`, `:class` and `xlink:href` are rendered, where `0.8.0` dropped both. That accounts for its 21% more
  instructions and 30% more memory.
- `attributes-typical-tags` writes the empty `value` of one of its eight tags.
- `css-class-add-array`, `css-class-add-fallback` and `css-class-add-string` keep every class name that HTML allows,
  such as `@md:flex` or `!mt-0`, where `0.8.0` validated each name and dropped those. They run 23% to 52% fewer
  instructions.

## What the cases do

Every case is a batch of inputs for one public helper, built from literals without randomness or the clock. The "Inputs"
column is the number of inputs in the batch. Most inputs make one call; an input of `naming-input-name-id` calls two
helpers, and an input of the `attribute-bag-*` cases makes several calls on one bag. The cases weigh what the packages
built on these helpers do most: rendering attribute arrays, followed by encoding, class merging, attribute bags and
validation.

- `attributes-page` and `attributes-page-tailwind` render the attributes of the 1,000 tags of a page.
- The other `attributes-*` cases render tags of one kind: one, four or eight flat attributes, `class`, `style`, `data`
  and `aria` arrays, enum, escaped and multibyte values, and SVG paths.
- `css-class-add-*` merge class lists into attribute arrays.
- `attribute-bag-*`, `encode-*`, `enum-normalize`, `naming-*`, `template-*` and `validator-*` call the helper they name.

The [testing guide](testing.md#benchmarks-tally-and-phpbench) describes the suite and how to run it.

## Software

| Component | Version                                                            |
| --------- | ------------------------------------------------------------------ |
| PHP       | `8.6.0` (CLI, NTS), OPcache enabled in shared memory, JIT disabled |
| PCRE      | `10.44`, with its JIT                                              |
| Tally     | `1.0.2`                                                            |
| PHPBench  | `1.7.1`                                                            |
| Kernel    | Linux `7.3`                                                        |
| CPU       | AMD Ryzen 5 5600X, 6 cores                                         |

Both tools use the configuration of the repository (`tally.php`, `phpbench.json`).

## How the versions were compared

The `0.9.0` numbers come from the working tree of the release. For `0.8.0` we took the `src/` directory of the tag,
renamed its namespace to the one of `0.9.0` so that the same benchmark files call it, and ran the same suite beside it.
Nothing else in `src/` was edited. The suite checks every output before it measures; for `0.8.0` that check was turned
off, because five cases return other output there.

Tally ran once for each version: its counts do not vary between runs. PHPBench ran ten iterations after one warm-up,
with 100 revolutions for the small cases and 10 for the two pages. The benchmark class declares five iterations, which
is what `composer phpbench` runs; these results used ten:

```bash
vendor/bin/tally run
vendor/bin/phpbench run --report=aggregate --iterations=10
```

## Measurement limits

- One machine and one PHP version. Instruction counts depend on the PHP build, so other builds give other absolute
  numbers; the differences between the two versions are what carries over.
- The helpers are measured alone. A real page also runs a framework, templates and I/O, and these savings are a smaller
  part of its time.
- JIT was disabled, as in the CI jobs. With JIT enabled the numbers would differ.
- Instruction counts do not see cache misses or branch prediction. Tally's cycle estimate does in part, and it is in the
  job summary of every pull request, not in this table.
- The `0.8.0` source ran under a renamed namespace. Class names of the same length and the same file layout make this
  neutral, but it is not the published package byte for byte.

[Back to documentation](../README.md#documentation)
