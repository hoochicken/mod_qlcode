<?php

/**
 * @package        mod_qlcode
 * @copyright      Copyright (C) 2026 ql.de All rights reserved.
 * @license        GNU General Public License version 2 or later; see LICENSE.txt
 *
 * Consistency checks between manifest, code, language files and media,
 * i.e. the things that break silently on install or update.
 */

namespace Hoochicken\Module\Qlcode\Tests\Unit\Package;

use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversNothing]
final class PackageTest extends TestCase
{
    private const ROOT = __DIR__ . '/../../..';

    private static function manifest(): \SimpleXMLElement
    {
        $xml = simplexml_load_file(self::ROOT . '/mod_qlcode.xml');
        self::assertInstanceOf(\SimpleXMLElement::class, $xml, 'mod_qlcode.xml is not valid XML');

        return $xml;
    }

    /** @return array<string, string> */
    private static function ini(string $file, string $tag = 'en-GB'): array
    {
        $strings = parse_ini_file(self::ROOT . "/language/$tag/$file", false, INI_SCANNER_RAW);
        self::assertIsArray($strings, "$file is not a valid ini file");

        return $strings;
    }

    public function testManifestIsASiteModuleWithServiceProvider(): void
    {
        $xml = self::manifest();

        $this->assertSame('module', (string) $xml['type']);
        $this->assertSame('site', (string) $xml['client']);
        $this->assertSame('upgrade', (string) $xml['method']);
        $this->assertSame('Hoochicken\Module\Qlcode', (string) $xml->namespace);
        $this->assertSame('src', (string) $xml->namespace['path']);
        $this->assertSame('services', (string) $xml->xpath('//files/folder[@module="mod_qlcode"]')[0]);
        $this->assertFileExists(self::ROOT . '/services/provider.php');
        $this->assertFileExists(self::ROOT . '/src/Dispatcher/Dispatcher.php');
    }

    public function testServiceProviderNamespacesMatchManifest(): void
    {
        $provider = file_get_contents(self::ROOT . '/services/provider.php');
        $namespace = str_replace('\\', '\\\\', (string) self::manifest()->namespace);

        $this->assertStringContainsString("new ModuleDispatcherFactory('\\\\$namespace')", $provider);
    }

    public function testFilesAndFoldersListedInManifestExist(): void
    {
        $xml = self::manifest();
        $entries = [];
        foreach ($xml->files->children() as $node) {
            $entries[] = (string) $node;
        }

        $this->assertSame(array_unique($entries), $entries, 'duplicate entries in <files>');
        foreach ($entries as $entry) {
            $this->assertFileExists(self::ROOT . '/' . $entry);
        }
        foreach ($xml->languages->language as $language) {
            $this->assertFileExists(self::ROOT . '/' . $language);
        }
    }

    public function testAllManifestLanguageKeysAreTranslated(): void
    {
        $xml = file_get_contents(self::ROOT . '/mod_qlcode.xml');
        preg_match_all('/\bMOD_QLCODE_[A-Z0-9_]+/', $xml, $matches);

        foreach (['en-GB', 'de-DE'] as $tag) {
            $strings = self::ini('mod_qlcode.ini', $tag) + self::ini('mod_qlcode.sys.ini', $tag);
            $missing = array_diff(array_unique($matches[0]), array_keys($strings));
            $this->assertSame([], array_values($missing), "language keys used in the manifest but not translated in $tag");
        }
    }

    public function testLanguagesHaveTheSameKeys(): void
    {
        $this->assertSame(array_keys(self::ini('mod_qlcode.ini')), array_keys(self::ini('mod_qlcode.ini', 'de-DE')));
        $this->assertSame(array_keys(self::ini('mod_qlcode.sys.ini')), array_keys(self::ini('mod_qlcode.sys.ini', 'de-DE')));
        $this->assertArrayHasKey('MOD_QLCODE_XMLDESCRIPTION', self::ini('mod_qlcode.sys.ini'));
    }

    public function testVersionsMatchUpdateServer(): void
    {
        $update = simplexml_load_file(self::ROOT . '/_jupdate/mod_qlcode.xml');
        $version = (string) self::manifest()->version;

        $this->assertSame($version, (string) $update->update->version);
        $this->assertStringContainsString("v$version.zip", (string) $update->update->downloads->downloadurl);
        $this->assertMatchesRegularExpression('/^' . $update->update->targetplatform['version'] . '$/', '6.2.0');
        $this->assertMatchesRegularExpression('/^' . $update->update->targetplatform['version'] . '$/', '5.4.0');
    }

    public function testLegacyEntryFilesAreGone(): void
    {
        $this->assertFileDoesNotExist(self::ROOT . '/mod_qlcode.php');
        $this->assertFileDoesNotExist(self::ROOT . '/helper.php');
    }

    public function testCachingIsOffByDefault(): void
    {
        // PHP output is usually personal (e.g. the visitor's cookies) and must not be cached for others
        $this->assertSame('0', (string) self::manifest()->xpath('//field[@name="cache"]')[0]['default']);
    }

    /** @return iterable<string, array{string}> */
    public static function phpFiles(): iterable
    {
        $root = realpath(self::ROOT);
        $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($root, \FilesystemIterator::SKIP_DOTS));
        foreach ($it as $file) {
            $path = str_replace('\\', '/', $file->getPathname());
            $relative = substr($path, \strlen($root) + 1);
            if ($file->getExtension() !== 'php' || preg_match('#^(vendor|\.git|tests)/#', $relative)) {
                continue;
            }
            yield $relative => [$path];
        }
    }

    #[DataProvider('phpFiles')]
    public function testPhpFileLints(string $path): void
    {
        exec(escapeshellarg(PHP_BINARY) . ' -l ' . escapeshellarg($path) . ' 2>&1', $output, $code);
        $this->assertSame(0, $code, implode("\n", $output));
    }
}
