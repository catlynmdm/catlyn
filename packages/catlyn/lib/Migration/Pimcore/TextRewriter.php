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

/**
 * Renames Pimcore names to Catlyn names in source text: configuration, templates, JavaScript,
 * .env files, class definitions and PHP strings.
 *
 * - Fully qualified class names and namespaces (also with escaped backslashes) are renamed
 *   with the rename map; those of bundles Catlyn does not include stay and are reported.
 * - Composer package names are renamed with the map; other pimcore/* packages are reported.
 * - Web addresses (pimcore.com, github.com/pimcore, ...) and Docker images stay.
 * - Database names, users, passwords, hosts and connection URLs stay: a database called
 *   "pimcore" keeps its name.
 * - Other spellings are renamed only where they are part of a name: pimcore_*, pimcore.*,
 *   pimcore:*, pimcoreadmin, PIMCORE_*, PimcoreCoreBundle, @PimcoreCore, \Pimcore::. A word on its
 *   own ("pimcore", "Pimcore", Docker volume names such as pimcore-database) stays.
 *
 * @internal
 */
final class TextRewriter
{
    private const string QUALIFIED_NAME = '/(?<![A-Za-z0-9\\\\])(\\\\{0,2})(Pimcore(?:(\\\\{1,2})[A-Za-z_][A-Za-z0-9_]*)+|Pimcore(?=::))/';

    // pimcore_x, pimcore.x, pimcore\x, pimcoreadmin, pimcore:x (not in user:pass URLs), /pimcore/,
    // PIMCORE_X, X_PIMCORE, PimcoreX, XPimcore, @PimcoreX, \Pimcore::
    private const string NAME_PART = '~pimcore(?=[_a-z0-9\\\\]|\.[A-Za-z_])|(?<![/:@\w])pimcore(?=:[A-Za-z_\s]|:$)|(?<=/)pimcore(?=/)|PIMCORE(?=_)|(?<=_)PIMCORE|(?<=[A-Za-z0-9_\\\\@])Pimcore|Pimcore(?=[A-Za-z0-9_\\\\]|::)~m';

    /** @var list<string> */
    private array $protectPatterns;

    private string $unsupportedTokenPattern;

    public function __construct(private readonly RenameMap $map)
    {
        $this->protectPatterns = [
            // web addresses and e-mail domains
            '~(?:[a-z][a-z0-9+.-]*://)?(?:[A-Za-z0-9-]+\.)*pimcore\.(?:com|org|io|cloud|dev|net|de|at)\b[^\s\'"<>)\]`]*~i',
            '~(?:github\.com|gitlab\.com|packagist\.org/packages|hub\.docker\.com/r)/pimcore\b[^\s\'"<>)\]`]*~i',
            // Docker images: there is no catlyn/catlyn image, see the Catlyn skeleton's docker-compose.yaml
            '~(?<![\w/.-])pimcore/pimcore:[A-Za-z0-9._-]+~',
            // database and cache connection URLs
            '~\b(?:mysql|mysqli|mariadb|pdo-mysql|pgsql|postgres|postgresql|sqlite|redis|rediss|amqp|amqps|mongodb|memcached)://[^\s\'"<>)]*~i',
        ];

        $unsupported = $map->unsupported();
        $tokens = array_keys($unsupported['config_roots']);
        foreach (array_keys($unsupported['bundles']) as $segment) {
            $tokens[] = 'Pimcore' . $segment;
            $tokens[] = 'pimcore' . strtolower(substr($segment, 0, -strlen('Bundle')));
        }
        usort($tokens, static fn (string $a, string $b): int => strlen($b) <=> strlen($a));
        $this->unsupportedTokenPattern = '/(?<![A-Za-z0-9])(?:' . implode('|', array_map(static fn (string $t): string => preg_quote($t, '/'), $tokens)) . ')\w*/';
    }

    public function rewrite(string $text): TextRewriteResult
    {
        $result = new TextRewriteResult($text);
        if (stripos($text, 'pimcore') === false) {
            return $result;
        }

        $placeholders = [];
        $protect = static function (string $value) use (&$placeholders): string {
            $key = "\x1A" . count($placeholders) . "\x1A";
            $placeholders[$key] = $value;

            return $key;
        };

        foreach ($this->protectPatterns as $i => $pattern) {
            $text = (string) preg_replace_callback($pattern, function (array $m) use ($protect, $result, $i): string {
                if ($i === 2) {
                    $result->addWarning(sprintf('Docker image "%s" left unchanged: use the catlynmdm/php images (see the docker-compose.yaml of catlyn/skeleton)', $m[0]));
                }

                return $protect($m[0]);
            }, $text);
        }

        // values of database settings: DATABASE_NAME=pimcore, MYSQL_USER: pimcore, dbname: pimcore_prod
        $text = (string) preg_replace_callback('/\\b([A-Za-z0-9_]*(?:database|dbname|db_name|user|username|password|host|host_socket|dsn))(\\s*[:=]\\s*)([\'"]?)((?![$%])[^\\s\'"#,}\\]]+)/i', static fn (array $m): string => $m[1] . $m[2] . $m[3] . $protect($m[4]), $text);

        // composer package names
        $packages = $this->map->composerPackages();
        $text = (string) preg_replace_callback('~(?<![\w/.@-])pimcore/([a-z0-9][a-z0-9_.-]*[a-z0-9])~', function (array $m) use ($packages, $protect, $result): string {
            $name = $m[0];
            if (array_key_exists($name, $packages)) {
                if ($packages[$name] === null) {
                    $result->addWarning(sprintf('"%s" has no Catlyn equivalent and is no longer needed: remove it', $name));

                    return $protect($name);
                }
                $result->count();

                return $protect($packages[$name]);
            }
            $result->addUnsupported(sprintf('package %s', $name));

            return $protect($name);
        }, $text);

        // class names and namespaces
        $text = (string) preg_replace_callback(self::QUALIFIED_NAME, function (array $m) use ($protect, $result): string {
            $separator = ($m[3] ?? '') !== '' ? $m[3] : '\\';
            $name = str_replace($separator, '\\', $m[2]);
            $new = $this->map->renameClass($name);
            if ($new === null) {
                $bundle = $this->map->unsupportedBundle($name);
                $result->addUnsupported($bundle !== null ? sprintf('%s (%s)', $name, $bundle) : $name);

                return $protect($m[0]);
            }
            $result->count();

            return $protect($m[1] . str_replace('\\', $separator, $new));
        }, $text);

        // configuration roots, service ids and bundle names of unsupported bundles
        $text = (string) preg_replace_callback($this->unsupportedTokenPattern, function (array $m) use ($protect, $result): string {
            $result->addUnsupported($m[0]);

            return $protect($m[0]);
        }, $text);

        $text = (string) preg_replace_callback(self::NAME_PART, static function (array $m) use ($result): string {
            $result->count();

            return RenameMap::replace($m[0]);
        }, $text);

        // placeholders can be nested
        for ($i = 0; $i < 3 && str_contains($text, "\x1A"); $i++) {
            $text = strtr($text, $placeholders);
        }
        $result->setText($text);

        return $result;
    }
}
