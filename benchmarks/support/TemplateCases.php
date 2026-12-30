<?php

declare(strict_types=1);

namespace uiawesome\html\helper\benchmarks\support;

use uiawesome\html\helper\Template;

/**
 * Cases of {@see Template}: templates and token values, each with the markup it must return.
 *
 * {@see Corpus} for the name, the runner and the repetitions of each case.
 */
final class TemplateCases
{
    /**
     * Pairs of the default element template, with empty and filled prefix and suffix, and literal `\n` separators.
     *
     * @return list<array{mixed, mixed}>
     */
    public static function element(): array
    {
        return [
            [
                [
                    "{prefix}\n{tag}\n{suffix}",
                    [
                        '{prefix}' => '',
                        '{tag}' => '<button class="btn">Save</button>',
                        '{suffix}' => '',
                    ],
                ],
                '<button class="btn">Save</button>',
            ],
            [
                [
                    "{prefix}\n{tag}\n{suffix}",
                    [
                        '{prefix}' => '<span class="input-group-text">@</span>',
                        '{tag}' => '<input type="text" name="user">',
                        '{suffix}' => '<div class="form-text">Your handle.</div>',
                    ],
                ],
                "<span class=\"input-group-text\">@</span>\n<input type=\"text\" name=\"user\">\n"
                . '<div class="form-text">Your handle.</div>',
            ],
            [
                [
                    '{label}\n{input}\n{hint}\n{error}',
                    [
                        '{label}' => '<label for="email">Email</label>',
                        '{input}' => '<input type="email" id="email">',
                        '{hint}' => '<div class="form-text">We never share it.</div>',
                        '{error}' => '',
                    ],
                ],
                "<label for=\"email\">Email</label>\n<input type=\"email\" id=\"email\">\n"
                . '<div class="form-text">We never share it.</div>',
            ],
        ];
    }

    /**
     * Pairs of form field templates with `\r\n` line endings, literal `\n` separators and empty tokens.
     *
     * @return list<array{mixed, mixed}>
     */
    public static function field(): array
    {
        return [
            [
                [
                    "<div class=\"{wrapperClass}\">\r\n{label}\r\n{beforeInput}\r\n{input}\r\n{afterInput}\r\n{hint}"
                    . "\r\n{error}\r\n</div>",
                    [
                        '{wrapperClass}' => 'mb-3 field-email',
                        '{label}' => '<label class="form-label" for="email">Email</label>',
                        '{beforeInput}' => '',
                        '{input}' => '<input type="email" class="form-control" id="email" name="email">',
                        '{afterInput}' => '',
                        '{hint}' => '<div class="form-text">We never share your email.</div>',
                        '{error}' => '',
                    ],
                ],
                "<div class=\"mb-3 field-email\">\n<label class=\"form-label\" for=\"email\">Email</label>\n"
                . "<input type=\"email\" class=\"form-control\" id=\"email\" name=\"email\">\n"
                . "<div class=\"form-text\">We never share your email.</div>\n</div>",
            ],
            [
                [
                    '{prefix}\n<fieldset class="{class}">\n<legend>{legend}</legend>\n{items}\n{hint}\n{error}\n'
                    . '</fieldset>\n{suffix}',
                    [
                        '{prefix}' => '',
                        '{class}' => 'choice-list',
                        '{legend}' => 'Notifications',
                        '{items}' => "<div class=\"form-check\">Email</div>\n<div class=\"form-check\">SMS</div>",
                        '{hint}' => '',
                        '{error}' => '<div class="invalid-feedback">Choose one.</div>',
                        '{suffix}' => '',
                    ],
                ],
                "<fieldset class=\"choice-list\">\n<legend>Notifications</legend>\n"
                . "<div class=\"form-check\">Email</div>\n<div class=\"form-check\">SMS</div>\n"
                . "<div class=\"invalid-feedback\">Choose one.</div>\n</fieldset>",
            ],
        ];
    }

    /**
     * Renders templates with token values.
     *
     * @param list<mixed> $batch Template and token values of each call.
     *
     * @return list<string> Rendered template of each call.
     */
    public static function runRender(array $batch): array
    {
        $results = [];

        foreach ($batch as $item) {
            /**
             * @var array{string, array<string, string>} $item
             */
            [$template, $tokenValues] = $item;

            $results[] = Template::render($template, $tokenValues);
        }

        return $results;
    }
}
