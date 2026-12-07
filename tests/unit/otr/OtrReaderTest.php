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

use function array_key_exists;
use function array_map;
use function basename;
use function count;
use function libxml_clear_errors;
use function libxml_get_errors;
use function libxml_use_internal_errors;
use function mkdir;
use function rmdir;
use function str_repeat;
use function sys_get_temp_dir;
use function uniqid;
use DateTimeImmutable;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Small;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(OtrReader::class)]
#[UsesClass(Invocation::class)]
#[UsesClass(Issue::class)]
#[UsesClass(IssueCounts::class)]
#[UsesClass(Metric::class)]
#[UsesClass(Outcome::class)]
#[UsesClass(PhptResult::class)]
#[UsesClass(Receipt::class)]
#[UsesClass(RunStatus::class)]
#[UsesClass(SchemaValidationException::class)]
#[UsesClass(SchemaVersion::class)]
#[UsesClass(TestMethodResult::class)]
#[UsesClass(TestResult::class)]
#[UsesClass(TestRun::class)]
#[UsesClass(TestRunCollection::class)]
#[UsesClass(TestStatus::class)]
#[UsesClass(Throwable::class)]
#[UsesClass(UnsupportedSchemaVersionException::class)]
#[TestDox('OtrReader')]
#[Small]
final class OtrReaderTest extends TestCase
{
    public function testRejectsALogfileThatIsNotValidOtrXml(): void
    {
        $this->expectException(SchemaValidationException::class);
        $this->expectExceptionMessageIsOrContains('invalid.xml is not a valid OTR XML logfile');

        (new OtrReader)->read($this->fixture('invalid.xml'));
    }

    public function testRestoresLibxmlErrorHandlingAfterValidatingALogfile(): void
    {
        $previous = libxml_use_internal_errors(false);

        try {
            (new OtrReader)->read($this->fixture('minimal.xml'));

            $this->assertFalse(libxml_use_internal_errors(true));
        } finally {
            libxml_use_internal_errors($previous);
        }
    }

    public function testDoesNotLeaveValidationErrorsInTheGlobalLibxmlErrorBuffer(): void
    {
        $previous = libxml_use_internal_errors(true);

        try {
            try {
                (new OtrReader)->read($this->fixture('invalid.xml'));
            } catch (SchemaValidationException) {
            }

            $this->assertSame([], libxml_get_errors());
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }
    }

    public function testReadsARealLogfileIntoATestRun(): void
    {
        $run = (new OtrReader)->read($this->fixture('raytracer.xml'));

        $this->assertEquals(new DateTimeImmutable('2026-05-24T08:58:25.786969Z'), $run->startedAt());
        $this->assertSame(177, $run->testCount());
        $this->assertEqualsWithDelta(10.56532016, $run->totalTime(), 1e-9);

        $tests      = $run->tests();
        $cpuTimes   = $run->valuesFor(Metric::Cpu);
        $peakMemory = $run->valuesFor(Metric::Memory);
        $name       = 'SebastianBergmann\Raytracer\CameraTest::test_constructing_a_camera';

        if (!array_key_exists($name, $tests) ||
            !array_key_exists($name, $cpuTimes) ||
            !array_key_exists($name, $peakMemory)) {
            $this->fail('Expected test was not found in the parsed metrics');
        }

        $this->assertEqualsWithDelta(0.000549776, $tests[$name], 1e-12);
        $this->assertEqualsWithDelta(0.000524, $cpuTimes[$name], 1e-9);
        $this->assertSame(19962808.0, $peakMemory[$name]);
    }

    public function testCollectsTotalTimeAndOnlyTestsWithAMethodSourceAndResourceUsage(): void
    {
        $run = (new OtrReader)->read($this->fixture('minimal.xml'));

        $this->assertEquals(new DateTimeImmutable('2026-03-03T09:00:00.000000Z'), $run->startedAt());
        $this->assertSame(1.5, $run->totalTime());
        $this->assertSame(['Vendor\GroupTest::test_alpha' => 0.25], $run->tests());
        $this->assertSame(1, $run->testCount());
    }

    public function testCollectsPhptTestsKeyedByTheirFilePath(): void
    {
        $run = (new OtrReader)->read($this->fixture('phpunit.xml'));

        $name       = '/path/to/phpunit/tests/end-to-end/testdox/diff.phpt';
        $tests      = $run->tests();
        $cpuTimes   = $run->valuesFor(Metric::Cpu);
        $peakMemory = $run->valuesFor(Metric::Memory);

        if (!array_key_exists($name, $tests) ||
            !array_key_exists($name, $cpuTimes) ||
            !array_key_exists($name, $peakMemory)) {
            $this->fail('Expected PHPT test was not found in the parsed metrics');
        }

        $this->assertEqualsWithDelta(0.294980159, $tests[$name], 1e-12);
        $this->assertEqualsWithDelta(0.001841, $cpuTimes[$name], 1e-9);
        $this->assertSame(60843576.0, $peakMemory[$name]);
    }

    public function testRepresentsPhptTestsAsPhptResultsCarryingTheirFilePath(): void
    {
        $run  = (new OtrReader)->read($this->fixture('phpunit.xml'));
        $path = '/path/to/phpunit/tests/end-to-end/testdox/diff.phpt';

        foreach ($run->results() as $result) {
            if ($result instanceof PhptResult && $result->path() === $path) {
                $this->assertSame(TestStatus::Successful, $result->status());

                return;
            }
        }

        $this->fail('Expected a PhptResult for ' . $path);
    }

    public function testAssociatesTestsWithTheirConfiguredTestSuite(): void
    {
        $run = (new OtrReader)->read($this->fixture('phpunit.xml'));

        $methodSuite = null;
        $phptSuite   = null;

        foreach ($run->results() as $result) {
            if ($result instanceof TestMethodResult &&
                $result->className() === 'PHPUnit\Framework\assertArraysAreEqualIgnoringOrderTest') {
                $methodSuite = $result->suite();
            }

            if ($result instanceof PhptResult &&
                $result->path() === '/path/to/phpunit/tests/end-to-end/testdox/diff.phpt') {
                $phptSuite = $result->suite();
            }
        }

        $this->assertSame('unit', $methodSuite);
        $this->assertSame('end-to-end', $phptSuite);
    }

    public function testLeavesTestsWithoutAConfiguredSuiteUnassigned(): void
    {
        $run = (new OtrReader)->read($this->fixture('status.xml'));

        $this->assertNotSame([], $run->results());

        foreach ($run->results() as $result) {
            $this->assertNull($result->suite());
            $this->assertFalse($result->hasSuite());
        }
    }

    public function testReadsALogfileWithoutTests(): void
    {
        $run = (new OtrReader)->read($this->fixture('empty.xml'));

        $this->assertTrue($run->isEmpty());
        $this->assertSame(0, $run->testCount());
        $this->assertSame(5.0, $run->totalTime());
        $this->assertSame([], $run->tests());
    }

    public function testParsesLogfilesRegardlessOfTheNamespacePrefixesUsed(): void
    {
        $run = (new OtrReader)->read($this->fixture('prefixed.xml'));

        $this->assertSame(1, $run->testCount());
        $this->assertSame(1.5, $run->totalTime());
        $this->assertSame(['Vendor\GroupTest::test_alpha' => 0.25], $run->tests());
        $this->assertSame(['Vendor\GroupTest::test_alpha' => 0.2], $run->valuesFor(Metric::Cpu));
        $this->assertSame(['Vendor\GroupTest::test_alpha' => 1048576.0], $run->valuesFor(Metric::Memory));
    }

    public function testReportsZeroTotalTimeWhenTheSuiteHasNoResourceUsage(): void
    {
        $run = (new OtrReader)->read($this->fixture('without-total-time.xml'));

        $this->assertSame(0.0, $run->totalTime());
        $this->assertSame(1, $run->testCount());
    }

    public function testReadsADirectoryOfLogfilesSortedByStartTime(): void
    {
        $collection = (new OtrReader)->readDirectory($this->fixture('runs'));

        $this->assertSame(2, $collection->count());

        $runs = $collection->asArray();

        if (count($runs) !== 2) {
            $this->fail('Expected exactly two runs in the collection');
        }

        $this->assertSame('bbb.xml', basename($runs[0]->file()));
        $this->assertSame('aaa.xml', basename($runs[1]->file()));
        $this->assertEquals(new DateTimeImmutable('2026-01-01T10:00:00.000000Z'), $runs[0]->startedAt());
        $this->assertEquals(new DateTimeImmutable('2026-02-02T10:00:00.000000Z'), $runs[1]->startedAt());
    }

    public function testCollectsTestResultsWithStatusReasonThrowableAndIssues(): void
    {
        $run = (new OtrReader)->read($this->fixture('status.xml'));

        $this->assertSame(13, $run->resultCount());
        $this->assertTrue($run->hasResults());
        $this->assertSame(
            [
                'SUCCESSFUL' => 4,
                'FAILED'     => 2,
                'ERRORED'    => 2,
                'ABORTED'    => 2,
                'SKIPPED'    => 3,
            ],
            $run->statusCounts(),
        );
        $this->assertSame(2, $run->issueCount());

        $error = $this->findByMethod($run, 'testError');
        $this->assertSame(TestStatus::Errored, $error->status());

        $errorThrowable = $error->throwable();

        if ($errorThrowable === null) {
            $this->fail('Expected testError to carry a throwable');
        }

        $this->assertSame('RuntimeException', $errorThrowable->type());
        $this->assertFalse($errorThrowable->assertionError());

        $failure = $this->findByMethod($run, 'testFailure');
        $this->assertSame(TestStatus::Failed, $failure->status());
        $this->assertSame('Failed asserting that false is true.', $failure->reason());

        $failureThrowable = $failure->throwable();

        if ($failureThrowable === null) {
            $this->fail('Expected testFailure to carry a throwable');
        }

        $this->assertTrue($failureThrowable->assertionError());

        $this->assertSame(TestStatus::Aborted, $this->findByMethod($run, 'testIncomplete')->status());
        $this->assertSame(TestStatus::Skipped, $this->findByMethod($run, 'testSkipped')->status());

        $risky = $this->findByMethod($run, 'testRisky');
        $this->assertSame(TestStatus::Successful, $risky->status());
        $issues = $risky->issues();
        $this->assertCount(1, $issues);
        $this->assertSame('risky', $issues[0]->type());

        $skippedByMetadata = $this->findByMethod($run, 'testSkippedByMetadata');
        $this->assertNull($skippedByMetadata->time());
        $this->assertSame('PHP > 9000.0.0 is required.', $skippedByMetadata->reason());
    }

    public function testReadsTestDoxPrettifiedClassAndMethodNames(): void
    {
        $run = (new OtrReader)->read($this->fixture('status.xml'));

        $error = $this->findByMethod($run, 'testError');

        $this->assertSame('Test result status with and without message', $error->prettifiedClassName());
        $this->assertSame('Error', $error->prettifiedMethodName());
    }

    public function testReadsTheTagsOfATest(): void
    {
        $run = (new OtrReader)->read($this->fixture('raytracer.xml'));

        $result = $this->findByMethod($run, 'test_can_map_Canvas_to_ANSI_string');

        $this->assertSame(['canvas', 'small'], $result->tags());
    }

    public function testIgnoresEmptyTags(): void
    {
        $run = (new OtrReader)->read($this->fixture('empty-tag.xml'));

        $result = $this->findByMethod($run, 'test_alpha');

        $this->assertSame(['first', 'second'], $result->tags());
    }

    public function testIgnoresStartedNodesWhoseOnlySourceIsANonPhptFile(): void
    {
        $run = (new OtrReader)->read($this->fixture('non-phpt-file-source.xml'));

        $this->assertTrue($run->isEmpty());
        $this->assertSame(0, $run->resultCount());
    }

    public function testContinuesScanningPhptCandidatesAfterEncounteringANonPhptFileSource(): void
    {
        $run = (new OtrReader)->read($this->fixture('phpt-after-non-phpt-file-source.xml'));

        $this->assertSame(1, $run->testCount());
        $this->assertSame(1, $run->resultCount());
        $this->assertArrayHasKey('/path/to/test.phpt', $run->tests());

        foreach ($run->results() as $result) {
            $this->assertInstanceOf(PhptResult::class, $result);
            $this->assertSame('/path/to/test.phpt', $result->path());
        }
    }

    public function testIgnoresReportedEventsThatDoNotBelongToATestMethodOrPhpt(): void
    {
        $run = (new OtrReader)->read($this->fixture('reported-without-test.xml'));

        $this->assertSame(1, $run->resultCount());

        $result = $this->findByMethod($run, 'test_alpha');

        $this->assertSame([], $result->issues());
        $this->assertFalse($result->hasIssues());
    }

    public function testContinuesScanningReportedEventsAfterEncounteringOneWithoutAMatchingTest(): void
    {
        $run = (new OtrReader)->read($this->fixture('reported-with-matching-test-after-orphan.xml'));

        $this->assertSame(1, $run->issueCount());

        $issues = $this->findByMethod($run, 'test_alpha')->issues();

        $this->assertCount(1, $issues);
        $this->assertSame('deprecation', $issues[0]->type());
    }

    public function testIgnoresResultsThatDoNotCarryAStatus(): void
    {
        $run = (new OtrReader)->read($this->fixture('result-without-status.xml'));

        $this->assertSame(0, $run->resultCount());
        $this->assertSame(1, $run->testCount());
        $this->assertSame(['Vendor\GroupTest::test_alpha' => 0.1], $run->tests());
    }

    public function testContinuesScanningFinishedEventsAfterEncounteringAResultWithoutAStatus(): void
    {
        $run = (new OtrReader)->read($this->fixture('result-with-status-after-result-without-status.xml'));

        $this->assertSame(1, $run->resultCount());

        $result = $this->findByMethod($run, 'test_beta');

        $this->assertSame(TestStatus::Successful, $result->status());
    }

    public function testReadsADirectoryWithoutLogfiles(): void
    {
        $directory = sys_get_temp_dir() . '/otr-report-' . uniqid();

        mkdir($directory);

        try {
            $collection = (new OtrReader)->readDirectory($directory);

            $this->assertTrue($collection->isEmpty());
            $this->assertSame(0, $collection->count());
        } finally {
            rmdir($directory);
        }
    }

    public function testRejectsALogfileThatUsesAVersionOfTheSchemaThatIsNotSupported(): void
    {
        $this->expectException(UnsupportedSchemaVersionException::class);
        $this->expectExceptionMessageIsOrContains('unsupported-version.xml uses version 9.9.9 of the schema');

        (new OtrReader)->read($this->fixture('unsupported-version.xml'));
    }

    public function testReadsALogfileThatDoesNotDeclareANamespaceForThePhpunitSpecificParts(): void
    {
        $run = (new OtrReader)->read($this->fixture('without-phpunit-namespace.xml'));

        $this->assertTrue($run->isEmpty());
        $this->assertNull($run->receipt());
    }

    public function testReadsARealLogfileWrittenByPhpunit135(): void
    {
        $run = (new OtrReader)->read($this->fixture('status-0.6.0.xml'));

        $this->assertEquals(new DateTimeImmutable('2026-12-04T09:54:30.478431Z'), $run->startedAt());
        $this->assertSame(12, $run->testCount());
        $this->assertSame(13, $run->resultCount());
        $this->assertEqualsWithDelta(0.022509723, $run->totalTime(), 1e-9);
        $this->assertSame(
            [
                'SUCCESSFUL' => 4,
                'FAILED'     => 2,
                'ERRORED'    => 2,
                'ABORTED'    => 2,
                'SKIPPED'    => 3,
            ],
            $run->statusCounts(),
        );

        foreach ($run->results() as $result) {
            $this->assertSame('default', $result->suite());
        }

        $receipt = $run->receipt();

        $this->assertNotNull($receipt);
        $this->assertSame(1796378070, $receipt->randomSeed());
        $this->assertSame('13.5.1', $receipt->invocation()->phpunitVersion());
        $this->assertSame('8.6.0', $receipt->invocation()->phpVersion());
        $this->assertSame('/path/to/phpunit/tests/end-to-end/logging/_files/status/phpunit.xml', $receipt->invocation()->configurationFile());
        $this->assertSame(RunStatus::Completed, $receipt->outcome()->status());
        $this->assertSame(2, $receipt->outcome()->shellExitCode());
        $this->assertSame(13, $receipt->outcome()->testsRun());
        $this->assertSame(3, $receipt->outcome()->issuesTriggeredByTestRunner()->total());
    }

    public function testReadsWhatWasRunFromTheReceiptOfATestRun(): void
    {
        $receipt = (new OtrReader)->read($this->fixture('receipt.xml'))->receipt();

        $this->assertNotNull($receipt);
        $this->assertSame(12345, $receipt->randomSeed());

        $invocation = $receipt->invocation();

        $this->assertSame('13.5.1', $invocation->phpunitVersion());
        $this->assertSame('8.5.12', $invocation->phpVersion());
        $this->assertSame('/path/to/project', $invocation->workingDirectory());
        $this->assertSame(['--configuration', '/path/to/project/phpunit.xml', '--stop-on-failure', '--filter', "it's a test"], $invocation->arguments());
        $this->assertSame('/path/to/project/phpunit.xml', $invocation->configurationFile());
        $this->assertSame(str_repeat('b', 64), $invocation->configurationFileChecksum());
        $this->assertSame(['/path/to/project/vendor/autoload.php', '/path/to/project/tests/bootstrap.php'], $invocation->bootstrapScripts());
        $this->assertSame(['Vendor\\Extension', '/path/to/project/tools/extension.phar'], $invocation->extensions());
        $this->assertSame('/path/to/phpunit.phar', $invocation->phar());
        $this->assertSame(str_repeat('a', 64), $invocation->pharChecksum());
    }

    public function testReadsHowTheTestRunEndedFromTheReceiptOfATestRun(): void
    {
        $receipt = (new OtrReader)->read($this->fixture('receipt.xml'))->receipt();

        $this->assertNotNull($receipt);

        $outcome = $receipt->outcome();

        $this->assertSame(RunStatus::Stopped, $outcome->status());
        $this->assertSame('failure', $outcome->stoppedBy());
        $this->assertNull($outcome->reason());
        $this->assertSame(1, $outcome->shellExitCode());
        $this->assertSame(0.75, $outcome->duration());
        $this->assertSame(7, $outcome->testsRun());
        $this->assertSame(6, $outcome->assertions());
        $this->assertSame(5, $outcome->erroredTests());
        $this->assertSame(4, $outcome->failedTests());
        $this->assertSame(3, $outcome->skippedTests());
        $this->assertSame(2, $outcome->incompleteTests());
        $this->assertSame(1, $outcome->riskyTests());
        $this->assertEquals(new IssueCounts(1, 2, 3, 4, 5, 6, 7, 8), $outcome->issuesTriggeredByTests());
        $this->assertEquals(new IssueCounts(11, 12, 13, 14, 15, 16, 17, 18), $outcome->issuesTriggeredByTestRunner());
    }

    public function testReadsAReceiptThatDoesNotSayWhatIsOptional(): void
    {
        $receipt = (new OtrReader)->read($this->fixture('receipt-without-optional-parts.xml'))->receipt();

        $this->assertNotNull($receipt);
        $this->assertNull($receipt->randomSeed());
        $this->assertNull($receipt->invocation()->phpVersion());
        $this->assertSame([], $receipt->invocation()->arguments());
        $this->assertSame('/path/to/project/phpunit.xml', $receipt->invocation()->configurationFile());
        $this->assertNull($receipt->invocation()->configurationFileChecksum());
        $this->assertSame([], $receipt->invocation()->bootstrapScripts());
        $this->assertSame([], $receipt->invocation()->extensions());
        $this->assertSame('/path/to/phpunit.phar', $receipt->invocation()->phar());
        $this->assertNull($receipt->invocation()->pharChecksum());
        $this->assertNull($receipt->outcome()->stoppedBy());
        $this->assertNull($receipt->outcome()->reason());
    }

    public function testReadsAReceiptRegardlessOfTheNamespacePrefixesUsed(): void
    {
        $receipt = (new OtrReader)->read($this->fixture('receipt-prefixed.xml'))->receipt();

        $this->assertNotNull($receipt);
        $this->assertSame(12345, $receipt->randomSeed());
        $this->assertSame('13.5.1', $receipt->invocation()->phpunitVersion());
        $this->assertSame('8.5.12', $receipt->invocation()->phpVersion());
        $this->assertSame(RunStatus::Completed, $receipt->outcome()->status());
    }

    public function testDoesNotReadAReceiptFromALogfileWrittenByPhpunit134(): void
    {
        $this->assertNull((new OtrReader)->read($this->fixture('status.xml'))->receipt());
    }

    public function testDoesNotReadAReceiptThatDoesNotSayHowTheTestRunEnded(): void
    {
        $this->assertNull((new OtrReader)->read($this->fixture('invocation-without-outcome.xml'))->receipt());
    }

    public function testDoesNotReadAReceiptThatDoesNotSayWhatWasRun(): void
    {
        $this->assertNull((new OtrReader)->read($this->fixture('outcome-without-invocation.xml'))->receipt());
    }

    public function testUsesTheStartOfTheTestRunRatherThanTheStartOfTheRootTestSuite(): void
    {
        $run = (new OtrReader)->read($this->fixture('receipt.xml'));

        $this->assertEquals(new DateTimeImmutable('2026-12-04T10:00:00.000000Z'), $run->startedAt());
    }

    public function testPrefersTheResourceUsageOfTheRootTestSuiteOverTheDurationOfTheReceipt(): void
    {
        $run = (new OtrReader)->read($this->fixture('receipt.xml'));

        $this->assertSame(0.5, $run->totalTime());
    }

    public function testAssociatesTestsOfALogfileWrittenByPhpunit135WithTheirConfiguredTestSuite(): void
    {
        $run = (new OtrReader)->read($this->fixture('receipt.xml'));

        $this->assertSame('unit', $this->findByMethod($run, 'testOne')->suite());
    }

    public function testReadsALogfileOfATestRunThatWasNotStarted(): void
    {
        $run = (new OtrReader)->read($this->fixture('not-started.xml'));

        $this->assertTrue($run->isEmpty());
        $this->assertFalse($run->hasResults());
        $this->assertSame(0.0, $run->totalTime());
        $this->assertEquals(new DateTimeImmutable('2026-12-04T10:00:00.000000Z'), $run->startedAt());

        $receipt = $run->receipt();

        $this->assertNotNull($receipt);
        $this->assertSame(RunStatus::NotStarted, $receipt->outcome()->status());
        $this->assertSame('Cannot open bootstrap script "does-not-exist.php"', $receipt->outcome()->reason());
        $this->assertSame(['does-not-exist.php'], $receipt->invocation()->bootstrapScripts());
    }

    public function testReadsALogfileOfATestRunThatDidNotReachItsEnd(): void
    {
        $run = (new OtrReader)->read($this->fixture('ended-prematurely.xml'));

        $this->assertSame(['Vendor\\ExampleTest::testOne' => 0.1], $run->tests());
        $this->assertSame(2, $run->resultCount());

        $aborted = $this->findByMethod($run, 'testThatEndsThePhpProcess');

        $this->assertSame(TestStatus::Aborted, $aborted->status());
        $this->assertNull($aborted->time());
        $this->assertSame('Fatal error: Premature end of PHP process when running Vendor\\ExampleTest::testThatEndsThePhpProcess.', $aborted->reason());
        $this->assertTrue($run->isKnownToBeIncomplete());
    }

    public function testFallsBackToTheDurationOfTheReceiptWhenTheRootTestSuiteHasNoResourceUsage(): void
    {
        $run = (new OtrReader)->read($this->fixture('ended-prematurely.xml'));

        $this->assertSame(1.234, $run->totalTime());
    }

    public function testReadsADirectoryOfLogfilesWrittenByDifferentVersionsOfPhpunit(): void
    {
        $runs = (new OtrReader)->readDirectory($this->fixture('runs-mixed'))->asArray();

        $this->assertCount(3, $runs);
        $this->assertSame(
            ['a-phpunit-13.4.xml', 'b-phpunit-13.5-completed.xml', 'c-phpunit-13.5-interrupted.xml'],
            array_map(static fn (TestRun $run): string => basename($run->file()), $runs),
        );
        $this->assertSame(
            [false, false, true],
            array_map(static fn (TestRun $run): bool => $run->isKnownToBeIncomplete(), $runs),
        );
    }

    private function findByMethod(TestRun $run, string $methodName): TestMethodResult
    {
        foreach ($run->results() as $result) {
            if ($result instanceof TestMethodResult && $result->methodName() === $methodName) {
                return $result;
            }
        }

        $this->fail('No result found for ' . $methodName);
    }

    /**
     * @return non-empty-string
     */
    private function fixture(string $name): string
    {
        return __DIR__ . '/../../fixture/' . $name;
    }
}
