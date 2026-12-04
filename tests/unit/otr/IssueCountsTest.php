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

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Small;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

#[CoversClass(IssueCounts::class)]
#[TestDox('IssueCounts')]
#[Small]
final class IssueCountsTest extends TestCase
{
    public function testExposesTheValuesItWasCreatedFrom(): void
    {
        $issueCounts = new IssueCounts(1, 2, 4, 8, 16, 32, 64, 128);

        $this->assertSame(1, $issueCounts->errors());
        $this->assertSame(2, $issueCounts->deprecations());
        $this->assertSame(4, $issueCounts->notices());
        $this->assertSame(8, $issueCounts->warnings());
        $this->assertSame(16, $issueCounts->phpunitErrors());
        $this->assertSame(32, $issueCounts->phpunitDeprecations());
        $this->assertSame(64, $issueCounts->phpunitNotices());
        $this->assertSame(128, $issueCounts->phpunitWarnings());
    }

    public function testSumsUpAllIssues(): void
    {
        $this->assertSame(255, new IssueCounts(1, 2, 4, 8, 16, 32, 64, 128)->total());
    }

    public function testSumsUpDeprecationsAndPhpunitDeprecations(): void
    {
        $this->assertSame(34, new IssueCounts(1, 2, 4, 8, 16, 32, 64, 128)->totalDeprecations());
    }
}
