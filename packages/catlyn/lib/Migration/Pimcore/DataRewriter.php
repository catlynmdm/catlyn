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

use UnexpectedValueException;

/**
 * Renames Pimcore class names in stored data: PHP serialize() output (versions, recycle bin,
 * object fields, tmp store, ...), JSON and plain text.
 *
 * Serialized data is parsed, not searched and replaced: "Catlyn" is one character shorter than
 * "Pimcore", so every string and class name length is written again. Values that look serialized
 * but do not parse are left as they are and reported.
 *
 * Only class and namespace names, public bundle paths (/bundles/pimcoreadmin/) and admin icon
 * classes (pimcore_icon_*) are renamed: other text, such as a product description that mentions
 * Pimcore, stays.
 *
 * @internal
 */
final class DataRewriter
{
    private const int MAX_DEPTH = 64;

    private const string QUALIFIED_NAME = '/(?<![A-Za-z0-9\\\\])Pimcore((\\\\{1,2})[A-Za-z_][A-Za-z0-9_]*)+/';

    /** @var array<string, string> */
    private array $textReplacements;

    private int $unparsable = 0;

    /** @var array<string, int> class => values that hold objects of it */
    private array $classes = [];

    public function __construct(private readonly RenameMap $map)
    {
        $this->textReplacements = $map->assetPaths() + ['pimcore_icon_' => 'catlyn_icon_'];
    }

    /**
     * The rewritten value, or null when nothing changed or the value cannot be rewritten safely.
     */
    public function rewrite(string $value): ?string
    {
        if (!self::mentionsPimcore($value)) {
            return null;
        }
        if (self::looksSerialized($value)) {
            $new = $this->rewriteSerialized($value);
            if ($new === null) {
                $this->unparsable++;

                return null;
            }

            return $new === $value ? null : $new;
        }
        if (!mb_check_encoding($value, 'UTF-8')) {
            // binary data, such as files stored in the database
            return null;
        }
        $new = $this->rewriteText($value);

        return $new === $value ? null : $new;
    }

    /**
     * Messages queued by Symfony Messenger's PhpSerializer: addslashes(serialize($envelope)),
     * base64-encoded when that is not valid UTF-8.
     */
    public function rewriteMessengerBody(string $body): ?string
    {
        $base64 = false;
        $serialized = stripslashes($body);
        if (!self::looksSerialized($serialized)) {
            $decoded = base64_decode($body, true);
            if ($decoded === false || !self::looksSerialized(stripslashes($decoded))) {
                return null;
            }
            $base64 = true;
            $serialized = stripslashes($decoded);
        }
        $new = $this->rewriteSerialized($serialized);
        if ($new === null) {
            $this->unparsable++;

            return null;
        }
        if ($new === $serialized) {
            return null;
        }
        $new = addslashes($new);

        return $base64 ? base64_encode($new) : $new;
    }

    /**
     * Number of values that looked serialized but could not be parsed, and were left unchanged.
     */
    /**
     * Notes the classes of the objects in a serialized value (also in nested serialized strings).
     */
    public function collectClasses(string $value): void
    {
        if (!str_contains($value, ':"') || !preg_match_all('/(?:^|[;{}"])[OC]:\\d+:"([A-Za-z_\\x80-\\xff\\\\][A-Za-z0-9_\\x80-\\xff\\\\]*)"/', $value, $m)) {
            return;
        }
        foreach (array_unique($m[1]) as $class) {
            $this->classes[$class] = ($this->classes[$class] ?? 0) + 1;
        }
    }

    /**
     * @return array<string, int> class => number of values with objects of it
     */
    public function classes(): array
    {
        ksort($this->classes);

        return $this->classes;
    }

    public function unparsableCount(): int
    {
        return $this->unparsable;
    }

    public static function mentionsPimcore(string $value): bool
    {
        return stripos($value, 'pimcore') !== false;
    }

    public static function looksSerialized(string $value): bool
    {
        return (bool) preg_match('/^(?:[aOC]:\d+:[{"]|s:\d+:"|E:\d+:"|[id]:[-+0-9.EINFA]+;|b:[01];|N;)/', $value);
    }

    /**
     * Rewrites a complete serialize() string, or returns null when it does not parse.
     */
    public function rewriteSerialized(string $value): ?string
    {
        try {
            $pos = 0;
            $new = $this->value($value, $pos, 0);
            if ($pos !== strlen($value)) {
                return null;
            }

            return $new;
        } catch (UnexpectedValueException) {
            return null;
        }
    }

    public function rewriteText(string $text): string
    {
        $text = (string) preg_replace_callback(self::QUALIFIED_NAME, function (array $m): string {
            $separator = $m[2];
            $name = str_replace($separator, '\\', $m[0]);
            $new = $this->map->renameClass($name);

            return $new === null ? $m[0] : str_replace('\\', $separator, $new);
        }, $text);

        // Links and images in WYSIWYG content carry the id and type of their element as attributes.
        // Catlyn reads catlyn_id and catlyn_type: without this it no longer follows a moved asset or
        // document, and the content loses its dependencies.
        if (str_contains($text, 'pimcore_') && str_contains($text, '<')) {
            $text = (string) preg_replace_callback(
                '/<(?:a|img)\b[^>]*>/i',
                static fn (array $m): string => (string) preg_replace('/(?<![\w-])pimcore_(id|type|disable_thumbnail)(\s*=)/', 'catlyn_$1$2', $m[0]),
                $text
            );
        }

        return strtr($text, $this->textReplacements);
    }

    private function renameClassName(string $class): string
    {
        return $this->map->renameClass($class) ?? $class;
    }

    private function value(string $s, int &$p, int $depth): string
    {
        if ($depth > self::MAX_DEPTH) {
            throw new UnexpectedValueException('Nested too deeply');
        }
        $type = $s[$p] ?? '';
        switch ($type) {
            case 'N':
                $this->expect($s, $p, 'N;');

                return 'N;';
            case 'b':
            case 'i':
            case 'd':
            case 'r':
            case 'R':
                $end = strpos($s, ';', $p);
                if ($end === false) {
                    throw new UnexpectedValueException('Unterminated scalar');
                }
                $token = substr($s, $p, $end - $p + 1);
                if (!preg_match('/^(?:b:[01]|[irR]:-?\d+|d:(?:-?INF|NAN|[-+]?[0-9.]+(?:E[-+]?\d+)?));$/', $token)) {
                    throw new UnexpectedValueException('Invalid scalar');
                }
                $p = $end + 1;

                return $token;
            case 's':
                $string = $this->string($s, $p, 's');
                $this->expect($s, $p, ';');
                $new = $this->rewriteString($string, $depth);

                return 's:' . strlen($new) . ':"' . $new . '";';
            case 'E':
                $string = $this->string($s, $p, 'E');
                $this->expect($s, $p, ';');
                $parts = explode(':', $string, 2);
                if (count($parts) === 2) {
                    $string = $this->renameClassName($parts[0]) . ':' . $parts[1];
                }

                return 'E:' . strlen($string) . ':"' . $string . '";';
            case 'a':
                $p += 2;
                $count = $this->integer($s, $p);
                $this->expect($s, $p, ':{');
                $out = 'a:' . $count . ':{';
                for ($i = 0; $i < $count * 2; $i++) {
                    $out .= $this->value($s, $p, $depth + 1);
                }
                $this->expect($s, $p, '}');

                return $out . '}';
            case 'O':
                $class = $this->renameClassName($this->string($s, $p, 'O'));
                $this->expect($s, $p, ':');
                $count = $this->integer($s, $p);
                $this->expect($s, $p, ':{');
                $out = 'O:' . strlen($class) . ':"' . $class . '":' . $count . ':{';
                for ($i = 0; $i < $count * 2; $i++) {
                    $out .= $this->value($s, $p, $depth + 1);
                }
                $this->expect($s, $p, '}');

                return $out . '}';
            case 'C':
                $class = $this->renameClassName($this->string($s, $p, 'C'));
                $this->expect($s, $p, ':');
                $length = $this->integer($s, $p);
                $this->expect($s, $p, ':{');
                $payload = substr($s, $p, $length);
                if (strlen($payload) !== $length) {
                    throw new UnexpectedValueException('Truncated payload');
                }
                $p += $length;
                $this->expect($s, $p, '}');
                // Serializable::serialize() output is usually serialize() output too
                $newPayload = self::looksSerialized($payload) ? ($this->rewriteSerialized($payload) ?? $payload) : $payload;

                return 'C:' . strlen($class) . ':"' . $class . '":' . strlen($newPayload) . ':{' . $newPayload . '}';
            default:
                throw new UnexpectedValueException(sprintf('Unexpected "%s" at %d', $type, $p));
        }
    }

    private function rewriteString(string $string, int $depth): string
    {
        if (!self::mentionsPimcore($string)) {
            return $string;
        }
        if (self::looksSerialized($string)) {
            try {
                $pos = 0;
                $nested = $this->value($string, $pos, $depth + 1);
                if ($pos === strlen($string)) {
                    return $nested;
                }
            } catch (UnexpectedValueException) {
                // not serialized after all
            }
        }

        return $this->rewriteText($string);
    }

    /**
     * Reads <type>:<length>:"<bytes>" and returns the bytes.
     */
    private function string(string $s, int &$p, string $type): string
    {
        $this->expect($s, $p, $type . ':');
        $length = $this->integer($s, $p);
        $this->expect($s, $p, ':"');
        $string = substr($s, $p, $length);
        if (strlen($string) !== $length) {
            throw new UnexpectedValueException('Truncated string');
        }
        $p += $length;
        $this->expect($s, $p, '"');

        return $string;
    }

    private function integer(string $s, int &$p): int
    {
        if (!preg_match('/\G\d+/', $s, $m, 0, $p)) {
            throw new UnexpectedValueException('Expected a number');
        }
        $p += strlen($m[0]);

        return (int) $m[0];
    }

    private function expect(string $s, int &$p, string $expected): void
    {
        if ($p + strlen($expected) > strlen($s) || substr_compare($s, $expected, $p, strlen($expected)) !== 0) {
            throw new UnexpectedValueException(sprintf('Expected "%s" at %d', $expected, $p));
        }
        $p += strlen($expected);
    }
}
