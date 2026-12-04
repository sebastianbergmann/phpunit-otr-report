<?php declare(strict_types=1);
/*
 * This file is part of phpunit/otr-report.
 *
 * (c) Sebastian Bergmann <sebastian@phpunit.de>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */
namespace PHPUnit\OtrReport;

use const ENT_QUOTES;
use function array_map;
use function htmlspecialchars;
use function implode;
use function preg_match;
use function sprintf;
use function str_replace;
use function substr;
use SebastianBergmann\Template\Template;

/**
 * Renders the receipt of a test run, which PHPUnit 13.5 and newer record, for
 * the test results report. Nothing is rendered for a test run without a
 * receipt.
 */
final readonly class HtmlReceipt
{
    public function render(TestRun $run): string
    {
        $receipt = $run->receipt();

        if ($receipt === null) {
            return '';
        }

        $outcome = $receipt->outcome();

        $template = new Template(__DIR__ . '/html/receipt.html');

        $template->setVar(
            [
                'statusClass' => $outcome->status()->isCompleted() ? 'run-completed' : 'run-incomplete',
                'status'      => $this->escape($outcome->status()->value),
                'description' => $this->escape($outcome->description()),
                'rows'        => $this->rows($receipt),
            ],
        );

        return $template->render();
    }

    /**
     * The cards for what only the receipt of a test run says about its tests.
     */
    public function cards(TestRun $run): string
    {
        $receipt = $run->receipt();

        if ($receipt === null) {
            return '';
        }

        $outcome  = $receipt->outcome();
        $template = new Template(__DIR__ . '/html/receipt_card.html');
        $output   = '';

        $cards = [
            'assertions'           => $outcome->assertions(),
            'incomplete'           => $outcome->incompleteTests(),
            'risky'                => $outcome->riskyTests(),
            'issues (test runner)' => $outcome->issuesTriggeredByTestRunner()->total(),
        ];

        foreach ($cards as $label => $value) {
            $template->setVar(
                [
                    'value' => (string) $value,
                    'label' => $label,
                ],
            );

            $output .= $template->render();
        }

        return $output;
    }

    private function rows(Receipt $receipt): string
    {
        $invocation = $receipt->invocation();
        $outcome    = $receipt->outcome();

        $rows = [
            'Shell exit code' => (string) $outcome->shellExitCode(),
            'Duration'        => sprintf('%.3f s', $outcome->duration()),
            'Tests'           => sprintf(
                '%d run, %d assertions, %d errored, %d failed, %d skipped, %d incomplete, %d risky',
                $outcome->testsRun(),
                $outcome->assertions(),
                $outcome->erroredTests(),
                $outcome->failedTests(),
                $outcome->skippedTests(),
                $outcome->incompleteTests(),
                $outcome->riskyTests(),
            ),
            'Issues triggered by tests'       => $this->issueCounts($outcome->issuesTriggeredByTests()),
            'Issues triggered by test runner' => $this->issueCounts($outcome->issuesTriggeredByTestRunner()),
            'PHPUnit'                         => $this->escape($invocation->phpunitVersion()),
            'PHP'                             => $this->escape((string) $invocation->phpVersion()),
            'Working directory'               => $this->code($invocation->workingDirectory()),
            'PHAR'                            => $this->file($invocation->phar(), $invocation->pharChecksum()),
            'Arguments'                       => $this->arguments($invocation->arguments()),
            'Configuration file'              => $this->file($invocation->configurationFile(), $invocation->configurationFileChecksum()),
            'Bootstrap scripts'               => $this->codeList($invocation->bootstrapScripts()),
            'Extensions'                      => $this->codeList($invocation->extensions()),
            'Random seed'                     => (string) $receipt->randomSeed(),
        ];

        $template = new Template(__DIR__ . '/html/receipt_row.html');
        $output   = '';

        foreach ($rows as $label => $value) {
            if ($value === '') {
                continue;
            }

            $template->setVar(
                [
                    'label' => $label,
                    'value' => $value,
                ],
            );

            $output .= $template->render();
        }

        return $output;
    }

    private function issueCounts(IssueCounts $issueCounts): string
    {
        $counts = [
            'errors'               => $issueCounts->errors(),
            'deprecations'         => $issueCounts->deprecations(),
            'notices'              => $issueCounts->notices(),
            'warnings'             => $issueCounts->warnings(),
            'PHPUnit errors'       => $issueCounts->phpunitErrors(),
            'PHPUnit deprecations' => $issueCounts->phpunitDeprecations(),
            'PHPUnit notices'      => $issueCounts->phpunitNotices(),
            'PHPUnit warnings'     => $issueCounts->phpunitWarnings(),
        ];

        $details = [];

        foreach ($counts as $label => $count) {
            if ($count > 0) {
                $details[] = $label . ': ' . $count;
            }
        }

        if ($details === []) {
            return '0';
        }

        return sprintf('%d (%s)', $issueCounts->total(), implode(', ', $details));
    }

    /**
     * The arguments are quoted where a shell would require it, so that an
     * argument that contains whitespace can be told from two arguments.
     *
     * @param list<string> $arguments
     */
    private function arguments(array $arguments): string
    {
        if ($arguments === []) {
            return '';
        }

        return $this->code(
            implode(
                ' ',
                array_map(
                    static function (string $argument): string
                    {
                        if (preg_match('/^[A-Za-z0-9_.,:\/=@+-]+$/', $argument) === 1) {
                            return $argument;
                        }

                        return "'" . str_replace("'", "'\\''", $argument) . "'";
                    },
                    $arguments,
                ),
            ),
        );
    }

    private function file(?string $path, ?string $checksum): string
    {
        if ($path === null) {
            return '';
        }

        if ($checksum === null) {
            return $this->code($path);
        }

        return sprintf(
            '%s <span class="checksum" title="SHA-256: %s">sha256:%s</span>',
            $this->code($path),
            $this->escape($checksum),
            $this->escape(substr($checksum, 0, 12)),
        );
    }

    /**
     * @param list<string> $values
     */
    private function codeList(array $values): string
    {
        return implode('<br>', array_map($this->code(...), $values));
    }

    private function code(string $value): string
    {
        return '<code>' . $this->escape($value) . '</code>';
    }

    private function escape(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES);
    }
}
