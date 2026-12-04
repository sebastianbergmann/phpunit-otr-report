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
use function file_get_contents;
use function str_repeat;
use DateTimeImmutable;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Small;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(HtmlReceipt::class)]
#[UsesClass(Invocation::class)]
#[UsesClass(IssueCounts::class)]
#[UsesClass(Outcome::class)]
#[UsesClass(Receipt::class)]
#[UsesClass(RunStatus::class)]
#[UsesClass(TestRun::class)]
#[TestDox('HtmlReceipt')]
#[Small]
final class HtmlReceiptTest extends TestCase
{
    public function testRendersNothingForATestRunWithoutReceipt(): void
    {
        $run = $this->createTestRun(null);

        $this->assertSame('', (new HtmlReceipt)->render($run));
        $this->assertSame('', (new HtmlReceipt)->cards($run));
    }

    public function testRendersTheReceiptOfATestRun(): void
    {
        $this->assertSame(
            $this->expectation('html/receipt.html'),
            (new HtmlReceipt)->render($this->createTestRun($this->receipt())),
        );
    }

    public function testRendersOnlyWhatTheReceiptOfATestRunSays(): void
    {
        $this->assertSame(
            $this->expectation('html/receipt-without-optional-parts.html'),
            (new HtmlReceipt)->render($this->createTestRun($this->receiptWithoutOptionalParts())),
        );
    }

    public function testRendersCardsForWhatOnlyTheReceiptOfATestRunSays(): void
    {
        $this->assertSame(
            $this->expectation('html/receipt-cards.html'),
            (new HtmlReceipt)->cards($this->createTestRun($this->receipt())),
        );
    }

    public function testEscapesWhatTheReceiptOfATestRunSays(): void
    {
        $receipt = new Receipt(
            null,
            new Invocation(
                '<version>',
                '<php>',
                '/path/to/<project>',
                ['--filter', '<filter>'],
                '/path/to/<configuration>.xml',
                '<checksum>',
                ['/path/to/<bootstrap>.php'],
                ['Vendor\<Extension>'],
                '/path/to/<phpunit>.phar',
                null,
            ),
            new Outcome(
                RunStatus::NotStarted,
                null,
                'Cannot open bootstrap script "<bootstrap>.php"',
                2,
                0.0,
                0,
                0,
                0,
                0,
                0,
                0,
                0,
                new IssueCounts(0, 0, 0, 0, 0, 0, 0, 0),
                new IssueCounts(0, 0, 0, 0, 0, 0, 0, 0),
            ),
        );

        $html = (new HtmlReceipt)->render($this->createTestRun($receipt));

        $this->assertStringNotContainsString('<version>', $html);
        $this->assertStringNotContainsString('<php>', $html);
        $this->assertStringNotContainsString('<project>', $html);
        $this->assertStringNotContainsString('<filter>', $html);
        $this->assertStringNotContainsString('<configuration>', $html);
        $this->assertStringNotContainsString('<checksum>', $html);
        $this->assertStringNotContainsString('<bootstrap>', $html);
        $this->assertStringNotContainsString('<Extension>', $html);
        $this->assertStringNotContainsString('<phpunit>', $html);
        $this->assertStringContainsString('The test run was not started: Cannot open bootstrap script &quot;&lt;bootstrap&gt;.php&quot;', $html);
        $this->assertStringContainsString('<code>--filter &#039;&lt;filter&gt;&#039;</code>', $html);
        $this->assertStringContainsString('title="SHA-256: &lt;checksum&gt;">sha256:&lt;checksum&gt;</span>', $html);
    }

    private function receipt(): Receipt
    {
        return new Receipt(
            12345,
            new Invocation(
                '13.5.1',
                '8.5.12',
                '/path/to/project',
                ['--configuration', '/path/to/project/phpunit.xml', '--stop-on-failure', '--filter', "it's a test"],
                '/path/to/project/phpunit.xml',
                str_repeat('b', 64),
                ['/path/to/project/vendor/autoload.php', '/path/to/project/tests/bootstrap.php'],
                ['Vendor\Extension', '/path/to/project/tools/extension.phar'],
                '/path/to/phpunit.phar',
                str_repeat('a', 64),
            ),
            new Outcome(
                RunStatus::Stopped,
                'failure',
                null,
                1,
                0.75,
                7,
                6,
                5,
                4,
                3,
                2,
                1,
                new IssueCounts(1, 2, 3, 4, 5, 6, 7, 8),
                new IssueCounts(11, 12, 13, 14, 15, 16, 17, 18),
            ),
        );
    }

    private function receiptWithoutOptionalParts(): Receipt
    {
        return new Receipt(
            null,
            new Invocation('13.5.1', null, '/path/to/project', [], '/path/to/project/phpunit.xml', null, [], [], null, null),
            new Outcome(
                RunStatus::Completed,
                null,
                null,
                0,
                1.5,
                3,
                4,
                0,
                0,
                0,
                0,
                0,
                new IssueCounts(0, 0, 0, 0, 0, 0, 0, 0),
                new IssueCounts(0, 0, 0, 0, 0, 0, 0, 1),
            ),
        );
    }

    private function createTestRun(?Receipt $receipt): TestRun
    {
        return new TestRun('/path/to/run.xml', new DateTimeImmutable('2026-12-04T10:00:00.000000Z'), 1.5, [], [], [], [], $receipt);
    }

    /**
     * @param non-empty-string $path
     *
     * @return non-empty-string
     */
    private function expectation(string $path): string
    {
        $contents = file_get_contents(__DIR__ . '/../../expectations/' . $path);

        assert($contents !== false);
        assert($contents !== '');

        return $contents;
    }
}
