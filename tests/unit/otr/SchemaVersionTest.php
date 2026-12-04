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

use function basename;
use DOMDocument;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Small;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(SchemaVersion::class)]
#[UsesClass(UnsupportedSchemaVersionException::class)]
#[TestDox('SchemaVersion')]
#[Small]
final class SchemaVersionTest extends TestCase
{
    /**
     * @return iterable<string, array{0: non-empty-string, 1: SchemaVersion}>
     */
    public static function logfiles(): iterable
    {
        yield 'logfile written by PHPUnit 13.4' => ['status.xml', SchemaVersion::Version020];

        yield 'logfile written by PHPUnit 13.5' => ['status-0.6.0.xml', SchemaVersion::Version060];

        yield 'logfile that uses another namespace prefix' => ['prefixed.xml', SchemaVersion::Version020];

        yield 'logfile that does not declare a namespace for the PHPUnit-specific parts' => ['without-phpunit-namespace.xml', SchemaVersion::Version060];
    }

    /**
     * @param non-empty-string $logfile
     */
    #[DataProvider('logfiles')]
    public function testIsDetectedFromTheNamespaceADocumentDeclares(string $logfile, SchemaVersion $expected): void
    {
        $document = new DOMDocument;
        $document->load(__DIR__ . '/../../fixture/' . $logfile);

        $this->assertSame($expected, SchemaVersion::fromDocument($document, $logfile));
    }

    public function testIsTheNewestVersionForADocumentWithoutRootElement(): void
    {
        $this->assertSame(SchemaVersion::Version060, SchemaVersion::fromDocument(new DOMDocument, 'logfile.xml'));
    }

    public function testCannotBeDetectedForADocumentThatDeclaresAVersionThatIsNotSupported(): void
    {
        $document = new DOMDocument;
        $document->load(__DIR__ . '/../../fixture/unsupported-version.xml');

        $this->expectException(UnsupportedSchemaVersionException::class);
        $this->expectExceptionMessageIsOrContains('logfile.xml uses version 9.9.9 of the schema');

        SchemaVersion::fromDocument($document, 'logfile.xml');
    }

    public function testHasTheNamespaceOfThePhpunitSpecificParts(): void
    {
        $this->assertSame('https://schema.phpunit.de/otr/phpunit/0.2.0', SchemaVersion::Version020->namespace());
        $this->assertSame('https://schema.phpunit.de/otr/phpunit/0.6.0', SchemaVersion::Version060->namespace());
    }

    public function testHasASchemaFile(): void
    {
        $this->assertFileExists(SchemaVersion::Version020->schemaFile());
        $this->assertSame('otr-phpunit-0.2.0.xsd', basename(SchemaVersion::Version020->schemaFile()));

        $this->assertFileExists(SchemaVersion::Version060->schemaFile());
        $this->assertSame('otr-phpunit-0.6.0.xsd', basename(SchemaVersion::Version060->schemaFile()));
    }
}
