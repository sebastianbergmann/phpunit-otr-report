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

/**
 * What was run: the first part of the receipt of a test run that PHPUnit 13.5
 * and newer record.
 */
final readonly class Invocation
{
    private string $phpunitVersion;
    private ?string $phpVersion;
    private string $workingDirectory;

    /**
     * @var list<string>
     */
    private array $arguments;
    private ?string $configurationFile;
    private ?string $configurationFileChecksum;

    /**
     * @var list<string>
     */
    private array $bootstrapScripts;

    /**
     * @var list<string>
     */
    private array $extensions;
    private ?string $phar;
    private ?string $pharChecksum;

    /**
     * @param list<string> $arguments
     * @param list<string> $bootstrapScripts
     * @param list<string> $extensions
     */
    public function __construct(string $phpunitVersion, ?string $phpVersion, string $workingDirectory, array $arguments, ?string $configurationFile, ?string $configurationFileChecksum, array $bootstrapScripts, array $extensions, ?string $phar, ?string $pharChecksum)
    {
        $this->phpunitVersion            = $phpunitVersion;
        $this->phpVersion                = $phpVersion;
        $this->workingDirectory          = $workingDirectory;
        $this->arguments                 = $arguments;
        $this->configurationFile         = $configurationFile;
        $this->configurationFileChecksum = $configurationFileChecksum;
        $this->bootstrapScripts          = $bootstrapScripts;
        $this->extensions                = $extensions;
        $this->phar                      = $phar;
        $this->pharChecksum              = $pharChecksum;
    }

    public function phpunitVersion(): string
    {
        return $this->phpunitVersion;
    }

    public function phpVersion(): ?string
    {
        return $this->phpVersion;
    }

    public function workingDirectory(): string
    {
        return $this->workingDirectory;
    }

    /**
     * The arguments the test runner was invoked with.
     *
     * @return list<string>
     */
    public function arguments(): array
    {
        return $this->arguments;
    }

    public function configurationFile(): ?string
    {
        return $this->configurationFile;
    }

    /**
     * The SHA-256 hash of the XML configuration file.
     */
    public function configurationFileChecksum(): ?string
    {
        return $this->configurationFileChecksum;
    }

    /**
     * @return list<string>
     */
    public function bootstrapScripts(): array
    {
        return $this->bootstrapScripts;
    }

    /**
     * The class names of the extensions that were loaded and the paths of the
     * PHARs extensions were loaded from.
     *
     * @return list<string>
     */
    public function extensions(): array
    {
        return $this->extensions;
    }

    /**
     * The path of the PHAR when PHPUnit was run from a PHAR.
     */
    public function phar(): ?string
    {
        return $this->phar;
    }

    /**
     * The SHA-256 hash of the PHAR.
     */
    public function pharChecksum(): ?string
    {
        return $this->pharChecksum;
    }
}
