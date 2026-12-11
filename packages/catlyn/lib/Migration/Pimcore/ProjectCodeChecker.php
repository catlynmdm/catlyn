<?php

declare(strict_types=1);

/**
 * Catlyn
 *
 * This source file is licensed under the GNU General Public License version 3 (GPLv3).
 *
 * Full copyright and license information is available in
 * LICENSE.md and NOTICE.md which are distributed with this source code.
 *
 * @copyright  Copyright (c) Catlyn contributors and the original authors (see NOTICE.md)
 * @license    https://www.gnu.org/licenses/gpl-3.0.html  GNU General Public License version 3 (GPLv3)
 */

namespace Catlyn\Migration\Pimcore;

use FilesystemIterator;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;

/**
 * Looks in a project's PHP code for things that worked on Pimcore 11 and fail on Catlyn, where no
 * tool can make the change: they need a decision, or fail only when that line runs. It reads the
 * code and changes nothing.
 *
 * - Guzzle 8: RequestException has no hasResponse() and getResponse() any more.
 * - Symfony 7: commands with static $defaultName or $defaultDescription, message handlers that
 *   implement MessageHandlerInterface.
 * - Strict SQL mode: Pimcore switched it off for every connection, Catlyn keeps the server's mode.
 *   Element properties with a type the "properties" table does not know were stored with an empty
 *   type and now fail.
 * - symfony/http-client came with Pimcore and does not come with Catlyn.
 * - The application logger is a bundle of its own.
 *
 * @internal
 */
final class ProjectCodeChecker
{
    public const array PROPERTY_TYPES = ['text', 'document', 'asset', 'object', 'bool', 'select'];

    private const array DIRECTORIES = ['src', 'tests', 'bundles', 'lib'];

    /**
     * @return list<array{message: string, where: list<string>}> what to change, and in which files (with lines)
     */
    public function check(string $root): array
    {
        $root = rtrim($root, '/');
        $found = [];
        $usesHttpClient = [];
        $usesApplicationLogger = [];
        foreach ($this->phpFiles($root) as $relative) {
            $code = (string) file_get_contents($root . '/' . $relative);
            foreach ($this->checkFile($code) as [$message, $lines]) {
                $found[$message][] = $relative . ':' . $lines;
            }
            if (preg_match('/Symfony\\\\(?:Contracts\\\\HttpClient|Component\\\\HttpClient)\\\\/', $code)) {
                $usesHttpClient[] = $relative;
            }
            if (preg_match('/(?:Pimcore|Catlyn)\\\\(?:Log\\\\ApplicationLogger|Bundle\\\\ApplicationLoggerBundle)\b/', $code)) {
                $usesApplicationLogger[] = $relative;
            }
        }

        $composer = json_decode((string) @file_get_contents($root . '/composer.json'), true);
        $required = is_array($composer) ? array_merge((array) ($composer['require'] ?? []), (array) ($composer['require-dev'] ?? [])) : [];
        if ($usesHttpClient !== [] && !isset($required['symfony/http-client'])) {
            $found['symfony/http-client is used but not required. It came with Pimcore and does not come with Catlyn. Run: composer require "symfony/http-client:^7.4"'] = $usesHttpClient;
        }
        $bundles = (string) @file_get_contents($root . '/config/bundles.php');
        if ($usesApplicationLogger !== [] && !str_contains($bundles, 'ApplicationLoggerBundle')) {
            $found['The application logger is used but its bundle is not enabled. Add to config/bundles.php: Catlyn\Bundle\ApplicationLoggerBundle\CatlynApplicationLoggerBundle::class => [\'all\' => true],'] = $usesApplicationLogger;
        }
        $result = [];
        foreach ($found as $message => $where) {
            $result[] = ['message' => (string) $message, 'where' => $where];
        }

        return $result;
    }

    /**
     * @return list<array{0: string, 1: string}> what to change and the lines, such as "12, 40"
     */
    public function checkFile(string $code): array
    {
        $found = [];
        if (str_contains($code, 'GuzzleHttp') && preg_match_all('/->\s*(hasResponse|getResponse)\s*\(\s*\)/', $code, $m, PREG_OFFSET_CAPTURE)) {
            $found[] = ['Guzzle 8: RequestException has no hasResponse() or getResponse() any more. Check "$e instanceof \GuzzleHttp\Exception\ResponseException" before reading the response.', $this->lines($code, $m[0])];
        }
        if (preg_match_all('/static\s+(?:\??\w+\s+)?\$default(?:Name|Description)\b/', $code, $m, PREG_OFFSET_CAPTURE)) {
            $found[] = ['Symfony 7: static $defaultName and $defaultDescription are gone. Rector changes these with vendor/catlyn/catlyn/rector/symfony-7.php.', $this->lines($code, $m[0])];
        } elseif (preg_match_all('/(?:self|static)::\$default(?:Name|Description)\b/', $code, $m, PREG_OFFSET_CAPTURE)) {
            $found[] = ['Symfony 7: self::$defaultName or self::$defaultDescription is read but not declared any more. Remove the call: #[AsCommand] carries the value.', $this->lines($code, $m[0])];
        }
        if (preg_match_all('/\bimplements\b[^{]*\bMessageHandlerInterface\b/', $code, $m, PREG_OFFSET_CAPTURE)) {
            $found[] = ['Symfony 7: MessageHandlerInterface is gone. Rector changes these with vendor/catlyn/catlyn/rector/symfony-7.php (it puts #[AsMessageHandler] above the class).', $this->lines($code, $m[0])];
        }
        if (preg_match_all('/->\s*setProperty\s*\(\s*[^,()]+,\s*([\'"])([A-Za-z_-]+)\1/', $code, $m, PREG_OFFSET_CAPTURE)) {
            $bad = [];
            foreach ($m[2] as $i => [$type]) {
                if (!in_array($type, self::PROPERTY_TYPES, true)) {
                    $bad[] = $m[0][$i];
                }
            }
            if ($bad !== []) {
                $found[] = [sprintf('Strict SQL mode: setProperty() with a type that is not one of %s. Pimcore stored such a property with an empty type; on Catlyn the save fails with "Data truncated for column \'type\'". Use "text".', implode(', ', self::PROPERTY_TYPES)), $this->lines($code, $bad)];
            }
        }

        return $found;
    }

    /**
     * @param list<array{0: string, 1: int}> $matches
     */
    private function lines(string $code, array $matches): string
    {
        $lines = [];
        foreach ($matches as [, $offset]) {
            $lines[substr_count($code, "\n", 0, $offset) + 1] = true;
        }
        $lines = array_keys($lines);

        return implode(',', array_slice($lines, 0, 8)) . (count($lines) > 8 ? ',...' : '');
    }

    /**
     * @return list<string>
     */
    private function phpFiles(string $root): array
    {
        $files = [];
        foreach (self::DIRECTORIES as $dir) {
            if (!is_dir($root . '/' . $dir)) {
                continue;
            }
            $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root . '/' . $dir, FilesystemIterator::SKIP_DOTS));
            foreach ($iterator as $file) {
                /** @var SplFileInfo $file */
                if ($file->isFile() && !$file->isLink() && $file->getExtension() === 'php' && !preg_match('#/(vendor|node_modules)/#', $file->getPathname())) {
                    $files[] = substr($file->getPathname(), strlen($root) + 1);
                }
            }
        }
        sort($files);

        return $files;
    }
}
