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
 * A planned change to one project file: new content, a new name, or both.
 *
 * @internal
 */
final class FileChange
{
    /**
     * @param list<string> $warnings
     * @param list<string> $unsupported
     */
    public function __construct(
        public readonly string $path,
        public readonly string $oldContent,
        public readonly string $newContent,
        public readonly ?string $newPath = null,
        public readonly int $replacements = 0,
        public readonly array $warnings = [],
        public readonly array $unsupported = [],
    ) {
    }

    public function contentChanged(): bool
    {
        return $this->oldContent !== $this->newContent;
    }

    public function renamed(): bool
    {
        return $this->newPath !== null && $this->newPath !== $this->path;
    }

    public function targetPath(): string
    {
        return $this->newPath ?? $this->path;
    }

    /**
     * A line diff of the content change, with one line of context.
     */
    public function diff(int $maxLines = 200): string
    {
        $old = explode("\n", $this->oldContent);
        $new = explode("\n", $this->newContent);
        $out = [];
        if (count($old) === count($new)) {
            foreach ($old as $i => $line) {
                if ($line !== $new[$i]) {
                    $out[] = sprintf('@@ line %d', $i + 1);
                    $out[] = '- ' . $line;
                    $out[] = '+ ' . $new[$i];
                }
            }
        } else {
            foreach (self::lineDiff($old, $new) as $line) {
                $out[] = $line;
            }
        }
        if (count($out) > $maxLines) {
            $more = count($out) - $maxLines;
            $out = array_slice($out, 0, $maxLines);
            $out[] = sprintf('... %d more lines', $more);
        }

        return implode("\n", $out);
    }

    /**
     * @param list<string> $old
     * @param list<string> $new
     *
     * @return list<string>
     */
    private static function lineDiff(array $old, array $new): array
    {
        // strip the common head and tail, then show the middle as removed/added
        $start = 0;
        while ($start < count($old) && $start < count($new) && $old[$start] === $new[$start]) {
            $start++;
        }
        $endOld = count($old) - 1;
        $endNew = count($new) - 1;
        while ($endOld >= $start && $endNew >= $start && $old[$endOld] === $new[$endNew]) {
            $endOld--;
            $endNew--;
        }
        $out = [sprintf('@@ line %d', $start + 1)];
        for ($i = $start; $i <= $endOld; $i++) {
            if (!in_array($old[$i], array_slice($new, $start, $endNew - $start + 1), true)) {
                $out[] = '- ' . $old[$i];
            }
        }
        for ($i = $start; $i <= $endNew; $i++) {
            if (!in_array($new[$i], array_slice($old, $start, $endOld - $start + 1), true)) {
                $out[] = '+ ' . $new[$i];
            }
        }

        return $out;
    }
}
