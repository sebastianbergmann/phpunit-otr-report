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

use function assert;
use function glob;
use function libxml_clear_errors;
use function libxml_get_errors;
use function libxml_use_internal_errors;
use function substr;
use function usort;
use DateTimeImmutable;
use DOMDocument;
use DOMElement;
use DOMXPath;

final readonly class OtrReader
{
    /**
     * The id of the node for the root test suite. A logfile written by
     * PHPUnit 13.5 or newer nests this node in the node for the test run and
     * has no such node when no test suite was started.
     */
    private const string ROOT_TEST_SUITE_ID = '1';

    /**
     * @param non-empty-string $file
     *
     * @throws SchemaValidationException
     * @throws UnsupportedSchemaVersionException
     */
    public function read(string $file): TestRun
    {
        $dom = new DOMDocument;
        $dom->load($file);

        $schemaVersion = SchemaVersion::fromDocument($dom, $file);

        $this->validate($dom, $file, $schemaVersion);

        $xpath = new DOMXPath($dom);
        $xpath->registerNamespace('core', 'https://schemas.opentest4j.org/reporting/core/0.2.0');
        $xpath->registerNamespace('e', 'https://schemas.opentest4j.org/reporting/events/0.2.0');
        $xpath->registerNamespace('php', 'https://schema.phpunit.de/otr/php/0.1.0');
        $xpath->registerNamespace('phpunit', $schemaVersion->namespace());

        $firstStarted = $this->queryFirst($xpath, '/e:events/e:started[1]');

        assert($firstStarted instanceof DOMElement);

        $startedAt = new DateTimeImmutable($firstStarted->getAttribute('time'));
        $receipt   = $this->receipt($xpath);

        /** @var array<string, string> $parentOf */
        $parentOf = [];

        /** @var array<string, non-empty-string> $suiteNames */
        $suiteNames = [];

        $allStartedNodes = $xpath->query('//e:started');

        assert($allStartedNodes !== false);

        foreach ($allStartedNodes as $node) {
            assert($node instanceof DOMElement);

            $nodeId   = $node->getAttribute('id');
            $parentId = $node->getAttribute('parentId');

            if ($parentId !== '') {
                $parentOf[$nodeId] = $parentId;
            }

            // A configured test suite is a direct child of the root test suite
            // that carries no source of its own (unlike test classes, methods, or
            // PHPT files, which all reference a source).
            if ($parentId === self::ROOT_TEST_SUITE_ID && !$this->hasSource($xpath, $node)) {
                $name = $node->getAttribute('name');

                if ($name !== '') {
                    $suiteNames[$nodeId] = $name;
                }
            }
        }

        /** @var array<string, non-empty-string> $prettifiedClassNames */
        $prettifiedClassNames = [];

        $classStartedNodes = $xpath->query('//e:started[.//phpunit:classSource]');

        assert($classStartedNodes !== false);

        foreach ($classStartedNodes as $classStarted) {
            assert($classStarted instanceof DOMElement);

            $classId      = $classStarted->getAttribute('id');
            $classTestDox = $this->queryFirst($xpath, './/phpunit:testDox', $classStarted);

            if ($classTestDox instanceof DOMElement) {
                $prettifiedClassName = $classTestDox->getAttribute('prettifiedClassName');

                if ($prettifiedClassName !== '') {
                    $prettifiedClassNames[$classId] = $prettifiedClassName;
                }
            }
        }

        /** @var array<string, array{kind: 'method', className: non-empty-string, methodName: non-empty-string, displayName: non-empty-string, name: non-empty-string, prettifiedClassName: ?non-empty-string, prettifiedMethodName: ?non-empty-string, tags: list<non-empty-string>}|array{kind: 'phpt', path: non-empty-string, name: non-empty-string}> $tests */
        $tests = [];

        $startedNodes = $xpath->query('//e:started[.//phpunit:methodSource]');

        assert($startedNodes !== false);

        foreach ($startedNodes as $started) {
            assert($started instanceof DOMElement);

            $id     = $started->getAttribute('id');
            $source = $this->queryFirst($xpath, './/phpunit:methodSource', $started);

            assert($source instanceof DOMElement);

            $className   = $source->getAttribute('className');
            $methodName  = $source->getAttribute('methodName');
            $displayName = $started->getAttribute('name');

            assert($className !== '');
            assert($methodName !== '');
            assert($displayName !== '');

            $prettifiedMethodName = null;
            $methodTestDox        = $this->queryFirst($xpath, './/phpunit:testDox', $started);

            if ($methodTestDox instanceof DOMElement) {
                $prettifiedMethodNameAttr = $methodTestDox->getAttribute('prettifiedMethodName');

                if ($prettifiedMethodNameAttr !== '') {
                    $prettifiedMethodName = $prettifiedMethodNameAttr;
                }
            }

            $parentId            = $started->getAttribute('parentId');
            $prettifiedClassName = $parentId !== '' ? ($prettifiedClassNames[$parentId] ?? null) : null;

            $tests[$id] = [
                'kind'                 => 'method',
                'className'            => $className,
                'methodName'           => $methodName,
                'displayName'          => $displayName,
                'name'                 => $className . '::' . $displayName,
                'prettifiedClassName'  => $prettifiedClassName,
                'prettifiedMethodName' => $prettifiedMethodName,
                'tags'                 => $this->tags($xpath, $started),
            ];
        }

        $phptCandidateNodes = $xpath->query('//e:started[not(.//phpunit:methodSource) and not(.//phpunit:classSource)]');

        assert($phptCandidateNodes !== false);

        foreach ($phptCandidateNodes as $candidate) {
            assert($candidate instanceof DOMElement);

            $fileSource = $this->queryFirst($xpath, './/core:fileSource', $candidate);

            if ($fileSource === null) {
                continue;
            }

            $path = $fileSource->getAttribute('path');

            if (substr($path, -5) !== '.phpt') {
                continue;
            }

            $id = $candidate->getAttribute('id');

            $tests[$id] = [
                'kind' => 'phpt',
                'path' => $path,
                'name' => $path,
            ];
        }

        /** @var array<string, list<Issue>> $issuesById */
        $issuesById    = [];
        $reportedNodes = $xpath->query('//e:reported');

        assert($reportedNodes !== false);

        foreach ($reportedNodes as $reported) {
            assert($reported instanceof DOMElement);

            $id = $reported->getAttribute('id');

            if (!isset($tests[$id])) {
                continue;
            }

            $issueNodes = $xpath->query('.//phpunit:issue', $reported);

            assert($issueNodes !== false);

            foreach ($issueNodes as $issue) {
                assert($issue instanceof DOMElement);

                $type = $issue->getAttribute('type');

                assert($type !== '');

                $issuesById[$id][] = new Issue($type, $issue->getAttribute('message'));
            }
        }

        $times      = [];
        $cpuTimes   = [];
        $peakMemory = [];
        $totalTime  = null;
        $results    = [];

        $finishedNodes = $xpath->query('//e:finished');

        assert($finishedNodes !== false);

        foreach ($finishedNodes as $finished) {
            assert($finished instanceof DOMElement);

            $id    = $finished->getAttribute('id');
            $usage = $this->queryFirst($xpath, './/phpunit:resourceUsage', $finished);

            $time = null;

            if ($usage instanceof DOMElement) {
                $time = (float) $usage->getAttribute('time');

                if ($id === self::ROOT_TEST_SUITE_ID) {
                    $totalTime = $time;
                } elseif (isset($tests[$id])) {
                    $name              = $tests[$id]['name'];
                    $times[$name]      = $time;
                    $cpuTimes[$name]   = (float) $usage->getAttribute('cpuTime');
                    $peakMemory[$name] = (float) $usage->getAttribute('peakMemoryUsage');
                }
            }

            if (!isset($tests[$id])) {
                continue;
            }

            $result = $this->queryFirst($xpath, './core:result', $finished);

            if (!($result instanceof DOMElement)) {
                continue;
            }

            $status = TestStatus::tryFrom($result->getAttribute('status'));

            if ($status === null) {
                continue;
            }

            $reasonNode = $this->queryFirst($xpath, './core:reason', $result);
            $reason     = $reasonNode instanceof DOMElement ? $reasonNode->textContent : '';

            $throwable = null;
            $throwNode = $this->queryFirst($xpath, './phpunit:throwable', $result);

            if ($throwNode instanceof DOMElement) {
                $type = $throwNode->getAttribute('type');

                if ($type !== '') {
                    $throwable = new Throwable(
                        $type,
                        $throwNode->getAttribute('assertionError') === 'true',
                        $throwNode->textContent,
                    );
                }
            }

            $test   = $tests[$id];
            $issues = $issuesById[$id] ?? [];
            $suite  = $this->suiteFor($id, $parentOf, $suiteNames);

            if ($test['kind'] === 'phpt') {
                $results[] = new PhptResult(
                    $test['path'],
                    $status,
                    $reason,
                    $throwable,
                    $issues,
                    $time,
                    $suite,
                );
            } else {
                $results[] = new TestMethodResult(
                    $test['className'],
                    $test['methodName'],
                    $test['displayName'],
                    $status,
                    $reason,
                    $throwable,
                    $issues,
                    $time,
                    $test['prettifiedClassName'],
                    $test['prettifiedMethodName'],
                    $suite,
                    $test['tags'],
                );
            }
        }

        // The root test suite of a test run that did not reach its end has no
        // resource usage, and there is no root test suite when the test run
        // was not started
        $totalTime ??= $receipt?->outcome()->duration() ?? 0.0;

        return new TestRun($file, $startedAt, $totalTime, $times, $cpuTimes, $peakMemory, $results, $receipt);
    }

    /**
     * @throws SchemaValidationException
     * @throws UnsupportedSchemaVersionException
     */
    public function readDirectory(string $directory): TestRunCollection
    {
        $files = glob($directory . '/*.xml');

        if ($files === false) {
            // @codeCoverageIgnoreStart
            $files = [];
            // @codeCoverageIgnoreEnd
        }

        $runs = [];

        foreach ($files as $file) {
            assert($file !== '');

            $runs[] = $this->read($file);
        }

        usort(
            $runs,
            static fn (TestRun $a, TestRun $b): int => $a->startedAt() <=> $b->startedAt(),
        );

        return TestRunCollection::fromArray($runs);
    }

    /**
     * @throws SchemaValidationException
     */
    private function validate(DOMDocument $dom, string $file, SchemaVersion $schemaVersion): void
    {
        $previousUseInternalErrors = libxml_use_internal_errors(true);

        $valid  = $dom->schemaValidate($schemaVersion->schemaFile());
        $errors = libxml_get_errors();

        libxml_clear_errors();
        libxml_use_internal_errors($previousUseInternalErrors);

        if (!$valid) {
            throw new SchemaValidationException($file, $errors);
        }
    }

    /**
     * The receipt of the test run: a logfile written by PHPUnit 13.5 or newer
     * says what was run in its infrastructure element and how the test run
     * ended in the event that finishes the node for the test run.
     */
    private function receipt(DOMXPath $xpath): ?Receipt
    {
        $invocation = $this->queryFirst($xpath, '/e:events/core:infrastructure/phpunit:invocation');
        $outcome    = $this->queryFirst($xpath, '/e:events/e:finished/core:attachments/phpunit:outcome');

        if ($invocation === null || $outcome === null) {
            return null;
        }

        $randomSeed = $this->queryFirst($xpath, '/e:events/core:infrastructure/phpunit:randomSeed');

        return new Receipt(
            $randomSeed !== null ? (int) $randomSeed->textContent : null,
            $this->invocation($xpath, $invocation),
            $this->outcome($xpath, $outcome),
        );
    }

    private function invocation(DOMXPath $xpath, DOMElement $invocation): Invocation
    {
        $phpVersion        = $this->queryFirst($xpath, '/e:events/core:infrastructure/php:phpVersion');
        $configurationFile = $this->queryFirst($xpath, './phpunit:configurationFile', $invocation);
        $phar              = $this->queryFirst($xpath, './phpunit:phar', $invocation);

        return new Invocation(
            $invocation->getAttribute('version'),
            $phpVersion?->textContent,
            $invocation->getAttribute('workingDirectory'),
            $this->values($xpath, './phpunit:argument', $invocation),
            $configurationFile?->getAttribute('path'),
            $this->optionalAttribute($configurationFile, 'sha256'),
            $this->values($xpath, './phpunit:bootstrap/@path', $invocation),
            $this->values($xpath, './phpunit:extension/@className | ./phpunit:extension/@phar', $invocation),
            $phar?->getAttribute('path'),
            $this->optionalAttribute($phar, 'sha256'),
        );
    }

    private function outcome(DOMXPath $xpath, DOMElement $outcome): Outcome
    {
        $status = RunStatus::from($outcome->getAttribute('status'));
        $reason = $this->queryFirst($xpath, './phpunit:reason', $outcome)?->textContent;
        $tests  = $this->queryFirst($xpath, './phpunit:tests', $outcome);

        assert($tests instanceof DOMElement);

        return new Outcome(
            $status,
            $this->optionalAttribute($outcome, 'stoppedBy'),
            $reason !== null && $reason !== '' ? $reason : null,
            (int) $outcome->getAttribute('shellExitCode'),
            (float) $outcome->getAttribute('duration'),
            (int) $tests->getAttribute('run'),
            (int) $tests->getAttribute('assertions'),
            (int) $tests->getAttribute('errored'),
            (int) $tests->getAttribute('failed'),
            (int) $tests->getAttribute('skipped'),
            (int) $tests->getAttribute('incomplete'),
            (int) $tests->getAttribute('risky'),
            $this->issueCounts($xpath, './phpunit:issuesTriggeredByTests', $outcome),
            $this->issueCounts($xpath, './phpunit:issuesTriggeredByTestRunner', $outcome),
        );
    }

    private function issueCounts(DOMXPath $xpath, string $expression, DOMElement $outcome): IssueCounts
    {
        $issueCounts = $this->queryFirst($xpath, $expression, $outcome);

        assert($issueCounts instanceof DOMElement);

        return new IssueCounts(
            (int) $issueCounts->getAttribute('errors'),
            (int) $issueCounts->getAttribute('deprecations'),
            (int) $issueCounts->getAttribute('notices'),
            (int) $issueCounts->getAttribute('warnings'),
            (int) $issueCounts->getAttribute('phpunitErrors'),
            (int) $issueCounts->getAttribute('phpunitDeprecations'),
            (int) $issueCounts->getAttribute('phpunitNotices'),
            (int) $issueCounts->getAttribute('phpunitWarnings'),
        );
    }

    /**
     * @return list<string>
     */
    private function values(DOMXPath $xpath, string $expression, DOMElement $context): array
    {
        $nodes = $xpath->query($expression, $context);

        assert($nodes !== false);

        $values = [];

        foreach ($nodes as $node) {
            $values[] = (string) $node->nodeValue;
        }

        return $values;
    }

    /**
     * @return list<non-empty-string>
     */
    private function tags(DOMXPath $xpath, DOMElement $started): array
    {
        $tags = [];

        foreach ($this->values($xpath, './core:metadata/core:tags/core:tag', $started) as $tag) {
            if ($tag === '') {
                continue;
            }

            $tags[] = $tag;
        }

        return $tags;
    }

    /**
     * @return ?non-empty-string
     */
    private function optionalAttribute(?DOMElement $element, string $name): ?string
    {
        $value = $element?->getAttribute($name);

        if ($value === null || $value === '') {
            return null;
        }

        return $value;
    }

    private function hasSource(DOMXPath $xpath, DOMElement $node): bool
    {
        $sources = $xpath->query('.//phpunit:methodSource | .//phpunit:classSource | .//core:fileSource', $node);

        return $sources !== false && $sources->length > 0;
    }

    /**
     * Resolves the test suite a test belongs to by walking up the parent chain
     * until a configured test suite is reached.
     *
     * @param array<string, string>           $parentOf
     * @param array<string, non-empty-string> $suiteNames
     *
     * @return ?non-empty-string
     */
    private function suiteFor(string $id, array $parentOf, array $suiteNames): ?string
    {
        while (true) {
            if (isset($suiteNames[$id])) {
                return $suiteNames[$id];
            }

            if (!isset($parentOf[$id])) {
                return null;
            }

            $id = $parentOf[$id];
        }
    }

    private function queryFirst(DOMXPath $xpath, string $expression, ?DOMElement $context = null): ?DOMElement
    {
        $nodes = $xpath->query($expression, $context);

        if ($nodes === false) {
            // @codeCoverageIgnoreStart
            return null;
            // @codeCoverageIgnoreEnd
        }

        $node = $nodes->item(0);

        if (!($node instanceof DOMElement)) {
            return null;
        }

        return $node;
    }
}
