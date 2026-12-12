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
use JsonException;
use RecursiveCallbackFilterIterator;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use RuntimeException;
use SplFileInfo;
use stdClass;

/**
 * Renames Pimcore names in the files of a project that Rector does not handle: composer.json,
 * .env files, Docker files, config/, templates/, translations/, public/ (JavaScript, CSS and the
 * front controller), bin/, the non-PHP files in src/, and the class definitions and settings in
 * var/classes and var/config.
 *
 * PHP code in src/ is left to the Rector set in vendor/catlyn/catlyn/rector.
 *
 * @internal
 */
final class ProjectFileRewriter
{
    /** project code and configuration */
    public const string SCOPE_PROJECT = 'project';

    /** class definitions (var/classes) and settings written by the admin UI (var/config) */
    public const string SCOPE_VAR = 'var';

    private const array TEXT_EXTENSIONS = ['yaml', 'yml', 'twig', 'html', 'js', 'mjs', 'cjs', 'ts', 'css', 'scss', 'less', 'xml', 'xlf', 'json', 'neon', 'conf', 'ini', 'dist'];

    private const array SKIP_DIRECTORIES = ['vendor', 'node_modules', '.git', 'var/cache', 'var/log', 'var/tmp', 'var/versions', 'var/recyclebin', 'var/email', 'var/installer', 'var/application-logger', 'public/bundles', 'public/var', 'public/build'];

    private readonly TextRewriter $text;

    public function __construct(private readonly RenameMap $map)
    {
        $this->text = new TextRewriter($map);
    }

    /**
     * @param list<string> $scopes
     *
     * @return list<FileChange>
     */
    public function plan(string $root, array $scopes = [self::SCOPE_PROJECT, self::SCOPE_VAR]): array
    {
        $root = rtrim($root, '/');
        if (!is_dir($root)) {
            throw new RuntimeException(sprintf('"%s" is not a directory', $root));
        }
        $changes = [];
        foreach ($this->files($root, $scopes) as $relative) {
            $change = $this->planFile($root, $relative);
            if ($change !== null && ($change->contentChanged() || $change->renamed()) && !$this->writable($root, $change)) {
                // e.g. a file that Docker mounts read-only over another one
                $change = new FileChange($change->path, $change->oldContent, $change->oldContent, null, 0, [sprintf(
                    '%s is read-only here (a read-only Docker mount?) and was not changed. Convert the file it comes from, or this one by hand.',
                    $change->path
                )], $change->unsupported);
            }
            if ($change !== null) {
                $changes[] = $change;
            }
        }
        if (in_array(self::SCOPE_PROJECT, $scopes, true) && ($salt = $this->passwordSaltFile($root)) !== null) {
            $changes[] = $salt;
        }

        return $changes;
    }

    /**
     * Writes the planned changes. Renamed files are moved, and directories left empty removed.
     *
     * @param list<FileChange> $changes
     */
    public function apply(string $root, array $changes): void
    {
        $root = rtrim($root, '/');
        // check everything first, so a read-only file does not leave the project half converted
        foreach ($changes as $change) {
            if (($change->contentChanged() || $change->renamed()) && !$this->writable($root, $change)) {
                throw new RuntimeException(sprintf('Cannot write %s: nothing was changed', $change->path));
            }
        }
        $emptied = [];
        foreach ($changes as $change) {
            $source = $root . '/' . $change->path;
            if ($change->oldContent === '' && !file_exists($source) && !is_dir(dirname($source))) {
                mkdir(dirname($source), 0777, true);
            }
            $target = $root . '/' . $change->targetPath();
            if ($change->renamed()) {
                if (file_exists($target)) {
                    throw new RuntimeException(sprintf('Cannot rename %s: %s exists already', $change->path, $change->targetPath()));
                }
                if (!is_dir(dirname($target)) && !mkdir(dirname($target), 0777, true) && !is_dir(dirname($target))) {
                    throw new RuntimeException(sprintf('Cannot create %s', dirname($target)));
                }
                rename($source, $target);
                $emptied[dirname($source)] = true;
            }
            if ($change->contentChanged() && file_put_contents($target, $change->newContent) === false) {
                throw new RuntimeException(sprintf('Cannot write %s', $target));
            }
        }
        foreach (array_keys($emptied) as $dir) {
            while ($dir !== $root && str_starts_with($dir, $root) && is_dir($dir) && count((array) scandir($dir)) === 2) {
                rmdir($dir);
                $dir = dirname($dir);
            }
        }
    }

    private function writable(string $root, FileChange $change): bool
    {
        $source = $root . '/' . $change->path;
        if (!file_exists($source)) {
            // a new file: its closest existing directory must be writable
            $dir = dirname($source);
            while (!is_dir($dir) && $dir !== dirname($dir)) {
                $dir = dirname($dir);
            }

            return is_writable($dir);
        }

        return is_writable($source) && (!$change->renamed() || is_writable(dirname($source)));
    }

    /**
     * @param list<string> $scopes
     *
     * @return list<string> paths relative to $root
     */
    private function files(string $root, array $scopes): array
    {
        $files = [];
        if (in_array(self::SCOPE_PROJECT, $scopes, true)) {
            foreach ((array) scandir($root) as $name) {
                $name = (string) $name;
                if (is_file($root . '/' . $name) && ($name === 'composer.json' || str_starts_with($name, '.env') || preg_match('/^(docker-)?compose.*\.ya?ml$|^Dockerfile|^\.gitlab-ci\.yml$/', $name))) {
                    $files[] = $name;
                }
            }
            foreach (['.docker', 'docker', 'config', 'templates', 'translations', 'public', 'bin', 'src', 'assets'] as $dir) {
                foreach ($this->walk($root, $dir) as $relative) {
                    $extension = strtolower(pathinfo($relative, PATHINFO_EXTENSION));
                    $isPhp = $extension === 'php' || ($dir === 'bin' && $extension === '');
                    // PHP in src/ is Rector's job
                    if ($isPhp && $dir === 'src') {
                        continue;
                    }
                    if ($isPhp || in_array($extension, self::TEXT_EXTENSIONS, true) || ($dir === '.docker' || $dir === 'docker')) {
                        $files[] = $relative;
                    }
                }
            }
        }
        if (in_array(self::SCOPE_VAR, $scopes, true)) {
            foreach (['var/classes', 'var/config'] as $dir) {
                foreach ($this->walk($root, $dir) as $relative) {
                    if (in_array(strtolower(pathinfo($relative, PATHINFO_EXTENSION)), ['php', 'yaml', 'yml', 'json'], true)) {
                        $files[] = $relative;
                    }
                }
            }
        }
        sort($files);

        return array_values(array_unique($files));
    }

    /**
     * @return list<string>
     */
    private function walk(string $root, string $dir): array
    {
        if (!is_dir($root . '/' . $dir)) {
            return [];
        }
        $iterator = new RecursiveIteratorIterator(new RecursiveCallbackFilterIterator(
            new RecursiveDirectoryIterator($root . '/' . $dir, FilesystemIterator::SKIP_DOTS),
            static function (SplFileInfo $file) use ($root): bool {
                $relative = substr($file->getPathname(), strlen($root) + 1);

                return !$file->isLink() && !in_array($relative, self::SKIP_DIRECTORIES, true) && !in_array($file->getFilename(), ['vendor', 'node_modules', '.git'], true);
            }
        ));
        $files = [];
        foreach ($iterator as $file) {
            /** @var SplFileInfo $file */
            if ($file->isFile()) {
                $files[] = substr($file->getPathname(), strlen($root) + 1);
            }
        }

        return $files;
    }

    private function planFile(string $root, string $relative): ?FileChange
    {
        $content = (string) file_get_contents($root . '/' . $relative);
        $newPath = $this->renamePath($relative);
        $needsSymfony7 = (bool) preg_match('/^[ \t]*(enable_authenticator_manager:|type:[ \t]*annotation\b|enum:[ \t]*string\b|url:[ \t]*\S[^\n]*\n[ \t]+(host|port|dbname|user|password):[ \t]*~)/m', $content);
        if (!mb_check_encoding($content, 'UTF-8') || (stripos($content, 'pimcore') === false && $newPath === $relative && !$needsSymfony7)) {
            return null;
        }
        $warnings = [];
        if (basename($relative) === 'composer.json' && !str_contains($relative, '/')) {
            [$content2, $count, $warnings] = $this->composerJson($content);
        } else {
            $content2 = $content;
            $count = 0;
        }
        if (in_array(pathinfo($relative, PATHINFO_EXTENSION), ['yaml', 'yml'], true) && (str_starts_with($relative, 'config/') || str_starts_with($relative, 'src/'))) {
            [$content2, $fixes, $fixWarnings] = $this->symfony7($content2);
            $count += $fixes;
            $warnings = array_merge($warnings, $fixWarnings);
        }
        $result = $this->text->rewrite($content2);
        $newContent = $result->text();
        $count += $result->replacements();
        $warnings = array_merge($warnings, $result->warnings());
        $unsupported = $result->unsupported();
        if (preg_match('#^config/bundles\.php$#', $relative) && $unsupported !== []) {
            $warnings[] = 'Remove the bundles that Catlyn does not include from config/bundles.php (or install their Catlyn ports, if any).';
        }
        if ($relative === 'composer.json') {
            // only installed packages matter, not the project's own name or "suggest"
            $installed = json_decode($content2, true);
            $installed = is_array($installed) ? array_merge(array_keys((array) ($installed['require'] ?? [])), array_keys((array) ($installed['require-dev'] ?? []))) : [];
            $unsupported = array_values(array_filter($unsupported, static fn (string $u): bool => !str_starts_with($u, 'package ') || in_array(substr($u, 8), $installed, true)));
        }
        if ($newContent === $content && $newPath === $relative && $warnings === [] && $unsupported === []) {
            return null;
        }

        return new FileChange($relative, $content, $newContent, $newPath !== $relative ? $newPath : null, $count, $warnings, $unsupported);
    }

    public const string PASSWORD_SALT_FILE = 'config/packages/catlyn_legacy_passwords.yaml';

    /**
     * Pimcore hashed passwords with the salt "pimcore", Catlyn uses "catlyn": without this setting
     * no user created in Pimcore can log in.
     */
    private function passwordSaltFile(string $root): ?FileChange
    {
        if (file_exists($root . '/' . self::PASSWORD_SALT_FILE)) {
            return null;
        }
        foreach ($this->walk($root, 'config') as $relative) {
            if (preg_match('/^\s+salt:\s*[\'"]?pimcore\b/m', (string) file_get_contents($root . '/' . $relative))) {
                return null;
            }
        }
        $content = <<<'YAML'
            # Users created in Pimcore have password hashes made with the salt "pimcore".
            # Keep this file, or they cannot log in. (Added by vendor/bin/catlyn-migrate-project.)
            catlyn:
                security:
                    password:
                        salt: pimcore

            YAML;

        return new FileChange(self::PASSWORD_SALT_FILE, '', $content, null, 1);
    }

    /**
     * Configuration of the Pimcore 11 skeleton that Symfony 7.4 (and so Catlyn) no longer accepts.
     *
     * @return array{0: string, 1: int, 2: list<string>}
     */
    private function symfony7(string $content): array
    {
        $count = 0;
        $warnings = [];
        // security.enable_authenticator_manager was removed in Symfony 7
        $content = (string) preg_replace('/^[ \t]*enable_authenticator_manager:[^\n]*\n/m', '', $content, -1, $removed);
        // route loading with "annotation" was removed in Symfony 7: attributes are read with "attribute"
        $content = (string) preg_replace('/^([ \t]*type:[ \t]*)annotation\b/m', '$1attribute', $content, -1, $attributes);
        // doctrine-bundle 3 does not allow "url" next to host/port/dbname/user/password, not even set to ~
        $content = (string) preg_replace_callback(
            '/^([ \t]+url:[ \t]*\S[^\n]*\n)((?:[ \t]+(?:host|port|dbname|user|password):[ \t]*~[ \t]*\n)+)/m',
            static fn (array $m): string => $m[1],
            $content,
            -1,
            $nulls
        );
        // DBAL 4 knows MySQL's ENUM itself: the old "enum: string" mapping makes every table with an
        // ENUM column fail with: Column "..." has invalid type
        $enums = 0;
        if (preg_match('/^[ \t]*mapping_types:/m', $content)) {
            $content = (string) preg_replace('/^[ \t]+enum:[ \t]*string[ \t]*(?:#[^\n]*)?\n/m', '', $content, -1, $enums);
            // an empty "mapping_types:" is not valid
            $content = (string) preg_replace('/^([ \t]*)mapping_types:[ \t]*\n(?!\1[ \t]+\S)/m', '', $content);
        }
        $count += $removed + $attributes + $nulls + $enums;
        if (preg_match('/^[ \t]+url:[ \t]*\S/m', $content) && preg_match('/^[ \t]+(?:host|dbname):[ \t]*[^~\s]/m', $content)) {
            $warnings[] = 'doctrine-bundle 3 does not allow "url" together with host/port/dbname/user/password in one connection: keep one of the two.';
        }

        return [$content, $count, $warnings];
    }

    /**
     * config/pimcore/constants.php => config/catlyn/constants.php
     */
    private function renamePath(string $relative): string
    {
        $segments = explode('/', $relative);
        foreach ($segments as $i => $segment) {
            if (stripos($segment, 'pimcore') === false || preg_match('/data_?hub|portal_?engine|data_?importer|web_?to_?print|ecommerce|customer_?management/i', $segment)) {
                continue;
            }
            // A name changes only when a reference to it in a file changes the same way. So
            // PimcoreAdminBundle/ and pimcore_admin.yaml are renamed, and saml/pimcore-dev.xml or
            // PimcoreAssetListener.php, which the project named itself, stay.
            $segments[$i] = $segment === 'pimcore' ? 'catlyn' : $this->text->rewrite($segment)->text();
        }

        return implode('/', $segments);
    }

    /**
     * Packages named symfony/* that are not released with Symfony and have version numbers of
     * their own: symfony/webpack-encore-bundle is at 2.x, there is no ^7.4 of it.
     */
    private function hasOwnVersions(string $package): bool
    {
        return (bool) preg_match('~^symfony/(?:.*-contracts|contracts|polyfill.*|flex|.*-pack|maker-bundle|monolog-bundle|webpack-encore-bundle|stimulus-bundle|ux-.*|panther|security-acl|acl-bundle|thanks|proxy-manager-bridge|templating|swiftmailer-bundle|debug|inflector)$~', $package);
    }

    /**
     * Swaps the Pimcore packages for the Catlyn ones and raises the Symfony and PHP versions.
     *
     * @return array{0: string, 1: int, 2: list<string>}
     */
    private function composerJson(string $content): array
    {
        try {
            // objects stay objects: "extra": {} must not become []
            $json = json_decode($content, false, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $e) {
            return [$content, 0, ['composer.json is not valid JSON: ' . $e->getMessage()]];
        }
        if (!$json instanceof stdClass) {
            return [$content, 0, []];
        }
        $count = 0;
        $warnings = [];
        $packages = $this->map->composerPackages();
        foreach (['require', 'require-dev'] as $section) {
            if (!isset($json->{$section}) || !$json->{$section} instanceof stdClass) {
                continue;
            }
            $new = new stdClass();
            foreach ((array) $json->{$section} as $name => $constraint) {
                $name = (string) $name;
                if (array_key_exists($name, $packages)) {
                    $count++;
                    if ($packages[$name] !== null) {
                        $new->{$packages[$name]} = '^1.0';
                    }

                    continue;
                }
                if (str_starts_with($name, 'symfony/') && !$this->hasOwnVersions($name) && is_string($constraint) && !preg_match('/(^|[^0-9.])(7\.4|7\.\*|\*$)|\^7(\.[0-4])?$|>=\s*[67]/', $constraint)) {
                    $new->{$name} = '^7.4';
                    $count++;

                    continue;
                }
                if ($name === 'php' && is_string($constraint) && !preg_match('/8\.[4-9]/', $constraint)) {
                    $new->{$name} = '~8.4.0 || ~8.5.0';
                    $count++;

                    continue;
                }
                if (str_starts_with($name, 'pimcore/')) {
                    $warnings[] = sprintf('%s: package "%s" has no Catlyn equivalent. Remove it, or keep it only if it supports Catlyn.', $section, $name);
                }
                $new->{$name} = $constraint;
            }
            $json->{$section} = $new;
        }
        $platformPhp = $json->config->platform->php ?? null;
        if (is_string($platformPhp) && version_compare($platformPhp, '8.4.0', '<')) {
            $json->config->platform->php = '8.4.1';
            $count++;
        }
        if ($count === 0) {
            return [$content, 0, $warnings];
        }

        $indent = preg_match('/^\{\n( +)"/', $content, $m) ? strlen($m[1]) : 4;
        $encoded = json_encode($json, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        if ($indent !== 4) {
            $encoded = (string) preg_replace_callback('/^( +)/m', static fn (array $m): string => str_repeat(' ', intdiv(strlen($m[1]), 4) * $indent), $encoded);
        }

        return [$encoded . "\n", $count, $warnings];
    }
}
