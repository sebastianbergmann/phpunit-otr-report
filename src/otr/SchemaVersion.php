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
use function str_starts_with;
use function strlen;
use function substr;
use DOMDocument;
use DOMXPath;

/**
 * The versions of the schema for the PHPUnit-specific parts of an OTR XML
 * logfile that can be read.
 */
enum SchemaVersion: string
{
    private const string NAMESPACE_PREFIX = 'https://schema.phpunit.de/otr/phpunit/';

    /**
     * A document that does not declare a namespace for the PHPUnit-specific
     * parts is treated like a document that uses the newest version: when it
     * is not a valid OTR XML logfile, then schema validation reports that.
     *
     * @throws UnsupportedSchemaVersionException
     */
    public static function fromDocument(DOMDocument $document, string $file): self
    {
        $namespaces = new DOMXPath($document)->query('/*/namespace::*');

        assert($namespaces !== false);

        foreach ($namespaces as $namespace) {
            $uri = (string) $namespace->nodeValue;

            if (!str_starts_with($uri, self::NAMESPACE_PREFIX)) {
                continue;
            }

            $version = substr($uri, strlen(self::NAMESPACE_PREFIX));

            return self::tryFrom($version) ?? throw new UnsupportedSchemaVersionException($file, $version);
        }

        return self::Version060;
    }

    /**
     * @return non-empty-string
     */
    public function namespace(): string
    {
        return self::NAMESPACE_PREFIX . $this->value;
    }

    /**
     * @return non-empty-string
     */
    public function schemaFile(): string
    {
        return __DIR__ . '/../../schema/otr-phpunit-' . $this->value . '.xsd';
    }

    /**
     * PHPUnit 13.2, PHPUnit 13.3, and PHPUnit 13.4.
     */
    case Version020 = '0.2.0';

    /**
     * PHPUnit 13.5.
     */
    case Version060 = '0.6.0';
}
