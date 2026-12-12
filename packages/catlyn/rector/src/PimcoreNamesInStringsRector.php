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

namespace Catlyn\Rector;

use Catlyn\Migration\Pimcore\RenameMap;
use Catlyn\Migration\Pimcore\TextRewriter;
use PhpParser\Node;
use PhpParser\Node\InterpolatedStringPart;
use PhpParser\Node\Scalar\InterpolatedString;
use PhpParser\Node\Scalar\String_;
use Rector\Rector\AbstractRector;
use Symplify\RuleDocGenerator\ValueObject\CodeSample\CodeSample;
use Symplify\RuleDocGenerator\ValueObject\RuleDefinition;

/**
 * Renames Pimcore names in string literals: service ids, route names, configuration keys,
 * Twig template namespaces, command names, environment variables and class names in strings,
 * also in attribute arguments such as #[Route(name: 'pimcore_...')].
 */
final class PimcoreNamesInStringsRector extends AbstractRector
{
    private readonly TextRewriter $rewriter;

    public function __construct()
    {
        // strings in code hold column names and names of other systems too: only known names change
        $this->rewriter = new TextRewriter(RenameMap::default(), true);
    }

    public function getRuleDefinition(): RuleDefinition
    {
        return new RuleDefinition('Rename Pimcore names in strings to the Catlyn names', [
            new CodeSample(
                <<<'CODE_SAMPLE'
$container->get('pimcore.cache.core.handler');
$this->render('@PimcoreCore/Profiler/data_collector.html.twig');
$_ENV['PIMCORE_INSTALL_MYSQL_HOST_SOCKET'];
CODE_SAMPLE,
                <<<'CODE_SAMPLE'
$container->get('catlyn.cache.core.handler');
$this->render('@CatlynCore/Profiler/data_collector.html.twig');
$_ENV['CATLYN_INSTALL_MYSQL_HOST_SOCKET'];
CODE_SAMPLE
            ),
        ]);
    }

    /**
     * @return array<class-string<Node>>
     */
    public function getNodeTypes(): array
    {
        return [String_::class, InterpolatedString::class];
    }

    /**
     * @param String_|InterpolatedString $node
     */
    public function refactor(Node $node): ?Node
    {
        if ($node instanceof InterpolatedString) {
            // the parts have no scope of their own, so they are changed through their string
            $changed = false;
            foreach ($node->parts as $i => $part) {
                if ($part instanceof InterpolatedStringPart && ($value = $this->rename($part->value)) !== null) {
                    $node->parts[$i] = new InterpolatedStringPart($value, ['rawValue' => null] + $this->keep($part));
                    $changed = true;
                }
            }

            return $changed ? $node : null;
        }
        $value = $this->rename($node->value);

        return $value === null ? null : new String_($value, $this->keep($node));
    }

    private function rename(string $value): ?string
    {
        if (stripos($value, 'pimcore') === false) {
            return null;
        }
        $new = $this->rewriter->rewrite($value)->text();

        return $new === $value ? null : $new;
    }

    /**
     * @return array<string, mixed> the attributes that decide how the string is printed
     */
    private function keep(Node $node): array
    {
        $attributes = [];
        foreach (['kind', 'docLabel', 'docIndentation'] as $name) {
            if ($node->hasAttribute($name)) {
                $attributes[$name] = $node->getAttribute($name);
            }
        }

        return $attributes;
    }
}
