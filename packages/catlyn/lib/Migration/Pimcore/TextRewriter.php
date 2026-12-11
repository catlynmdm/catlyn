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
 * - Other spellings are renamed only where they are part of a Pimcore name: pimcore.*, pimcore:*,
 *   pimcoreadmin, PIMCORE_*, PimcoreCoreBundle, @PimcoreCore, \Pimcore::, and pimcore_* when the
 *   word after the underscore is one that Pimcore itself uses (pimcore_admin, pimcore_icon_...).
 *   A word on its own ("pimcore", "Pimcore", Docker volume names such as pimcore-database) stays.
 * - Names that belong to the project stay: its own classes (App\Security\PimcoreUserProvider),
 *   identifiers that only contain the word (isActiveInPimcore, PimcoreAssetListener) and
 *   pimcore_* names Pimcore does not have (pimcore_path, pimcore_local). They are often database
 *   columns or names in other systems, which this tool cannot see.
 * - In PHP strings ($codeStrings, used by the Rector rule) pimcore_* is renamed only when it is a
 *   known route, configuration root, service prefix, Twig name, icon class or similar.
 *
 * @internal
 */
final class TextRewriter
{
    private const string QUALIFIED_NAME = '/(?<![A-Za-z0-9\\\\])(\\\\{0,2})(Pimcore(?:(\\\\{1,2})[A-Za-z_][A-Za-z0-9_]*)+|Pimcore(?=::))/';

    // pimcore.x, pimcore\x, pimcoreadmin, pimcore:x (not in user:pass URLs), /pimcore/,
    // PIMCORE_X, X_PIMCORE, @PimcoreX, \Pimcore, Pimcore\, Pimcore::
    // (pimcore_x and words such as PimcoreCoreBundle are handled before, see rewrite())
    private const string NAME_PART = '~pimcore(?=[a-z0-9\\\\]|\.[A-Za-z_])|(?<![/:@\w])pimcore(?=:[A-Za-z_\s]|:$)|(?<=/)pimcore(?=/)|PIMCORE(?=_)|(?<=_)PIMCORE|(?<=[\\\\@])Pimcore|Pimcore(?=\\\\|::)~m';

    // a class of the project or of another vendor that has "Pimcore" in its name
    private const string FOREIGN_QUALIFIED_NAME = '/(?<![A-Za-z0-9_\\\\])\\\\{0,2}(?!Pimcore\\\\)[A-Za-z_][A-Za-z0-9_]*(?:\\\\{1,2}[A-Za-z_][A-Za-z0-9_]*)+/';

    // pimcore_x: the first word after the underscore and the whole name; a dot after it is group 2
    private const string UNDERSCORE_NAME = '/pimcore_([a-z0-9]+)[A-Za-z0-9_]*(?=(\.?))/';

    // pimcore_id, pimcore_type, pimcore_status and pimcore_parent are names of Pimcore (HTML
    // attributes of its editor) and just as often a project's own column or parameter: they stay
    private const array AMBIGUOUS_WORDS = ['id', 'type', 'status', 'parent'];

    // in PHP strings a name must start with one of these (or be a known name) to be renamed
    private const array CODE_STRING_PREFIXES = ['pimcore_bundle', 'pimcore_icon', 'pimcore_nav_icon', 'pimcore_material_icon'];

    /** @var list<string> */
    private array $protectPatterns;

    private string $unsupportedTokenPattern;

    /** @var array<string, true> words Pimcore itself uses after "pimcore_" */
    private array $nameWords;

    /** @var array<string, true> whole pimcore_* names from the rename map */
    private array $knownNames = [];

    /** @var list<string> pimcore_* names that start longer names: configuration roots, service prefixes */
    private array $knownPrefixes = self::CODE_STRING_PREFIXES;

    private string $knownWordPattern;

    /**
     * @param bool $codeStrings the text is a PHP string: rename pimcore_* only when it is a known name
     */
    public function __construct(private readonly RenameMap $map, private readonly bool $codeStrings = false)
    {
        $this->nameWords = array_fill_keys($map->nameWords(), true);
        // Twig names are not looked for in PHP strings: 'pimcore_user' or 'pimcore_object' there is
        // far more often an array key or a column than a Twig function
        $sections = ['config_roots', 'routes', 'settings_store_scopes', 'messenger_transports', 'translation_keys'];
        foreach ($codeStrings ? $sections : array_merge($sections, ['twig_functions', 'twig_filters', 'twig_tests', 'twig_tags']) as $section) {
            foreach (array_keys($map->get($section)) as $name) {
                $this->knownNames[(string) $name] = true;
            }
        }
        foreach (array_merge(array_keys($map->get('config_roots')), array_keys($map->get('service_prefixes'))) as $prefix) {
            $prefix = rtrim((string) $prefix, '.');
            if ($prefix !== 'pimcore') {
                $this->knownPrefixes[] = $prefix;
            }
        }
        // bundle names and the methods and properties that had "Pimcore" in their name
        // names from the map count as Pimcore's in files too (pimcore_test. is only used in tests)
        foreach (array_merge(array_keys($this->knownNames), $this->knownPrefixes) as $name) {
            if (preg_match('/^pimcore_([a-z0-9]+)/', $name, $m)) {
                $this->nameWords[$m[1]] = true;
            }
        }
        $words = array_keys($map->get('bundles'));
        foreach (['methods', 'properties'] as $section) {
            foreach ($map->get($section) as $members) {
                foreach (array_keys((array) $members) as $member) {
                    if (stripos((string) $member, 'pimcore') !== false) {
                        $words[] = (string) $member;
                    }
                }
            }
        }
        $words = array_values(array_unique($words));
        usort($words, static fn (string $a, string $b): int => strlen($b) <=> strlen($a));
        $this->knownWordPattern = '/(?<![A-Za-z0-9_])(?:' . implode('|', array_map(static fn (string $w): string => preg_quote($w, '/'), $words)) . ')(?![A-Za-z0-9_])/';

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
        $text = (string) preg_replace_callback('/\\b([A-Za-z0-9_]*(?:database|dbname|db_name|user|username|password|host|host_socket|dsn))(\\s*[:=]\\s*)([\'"]?)((?![$%])[^\\s\'"#,}\\]]+)/i', // (not "const user = pimcore.globalmanager.get('user')" in JavaScript: that is a call, not a value)
            static fn (array $m): string => str_contains($m[4], '(') ? $m[0] : $m[1] . $m[2] . $m[3] . $protect($m[4]), $text);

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

        // classes of the project and of other vendors keep their names
        $text = (string) preg_replace_callback(self::FOREIGN_QUALIFIED_NAME, static fn (array $m): string => str_contains($m[0], 'Pimcore') ? $protect($m[0]) : $m[0], $text);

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

        // PimcoreCoreBundle, setPimcoreSerializer: other words with "Pimcore" in them are not Pimcore's
        $text = (string) preg_replace_callback($this->knownWordPattern, static function (array $m) use ($protect, $result): string {
            $result->count();

            return $protect(RenameMap::replace($m[0]));
        }, $text);

        $text = (string) preg_replace_callback(self::UNDERSCORE_NAME, function (array $m) use ($protect, $result): string {
            if (!$this->isPimcoreName($m[0], $m[1], $m[2] === '.')) {
                if (!$this->codeStrings) {
                    $result->addWarning(sprintf('"%s" was left unchanged: it looks like a name of your own (a column, a parameter, a name in another system). Rename it by hand if it is not.', $m[0]));
                }

                return $protect($m[0]);
            }
            $result->count();

            return 'catlyn' . substr($m[0], strlen('pimcore'));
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

    /**
     * Is "pimcore_..." a name of Pimcore, or one the project (or its database) made up?
     */
    private function isPimcoreName(string $name, string $firstWord, bool $dotFollows): bool
    {
        if (isset($this->knownNames[$name])) {
            return true;
        }
        if (!$this->codeStrings) {
            return isset($this->nameWords[$firstWord]) && !($name === 'pimcore_' . $firstWord && in_array($firstWord, self::AMBIGUOUS_WORDS, true));
        }
        foreach ($this->knownPrefixes as $prefix) {
            if ($name === $prefix ? $dotFollows || isset($this->knownNames[$name]) : str_starts_with($name, $prefix . '_')) {
                return true;
            }
        }

        return false;
    }
}
