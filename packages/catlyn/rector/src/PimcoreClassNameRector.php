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
use PhpParser\Comment\Doc;
use PhpParser\Node;
use PhpParser\Node\Name;
use PhpParser\Node\Name\FullyQualified;
use PhpParser\Node\Stmt\GroupUse;
use PhpParser\Node\Stmt\Use_;
use Rector\Rector\AbstractRector;
use Symplify\RuleDocGenerator\ValueObject\CodeSample\CodeSample;
use Symplify\RuleDocGenerator\ValueObject\RuleDefinition;

/**
 * Renames Pimcore classes, interfaces, traits and namespaces to the Catlyn ones where they are
 * written: use statements (aliases are kept), names in code, and fully qualified names in
 * docblocks. Generated data object classes (Pimcore\Model\DataObject\Product) follow the same
 * rule. Classes of Pimcore bundles that Catlyn does not include stay.
 *
 * Unlike Rector's RenameClassRector this keeps the use statements, so the code keeps its short names.
 */
final class PimcoreClassNameRector extends AbstractRector
{
    // Pimcore\Model\Asset, \Pimcore\Model\Asset, or the global class written as \Pimcore
    private const string DOC_NAME = '/(?<![A-Za-z0-9_\\\\])(\\\\?)(Pimcore(?:\\\\[A-Za-z_][A-Za-z0-9_]*)+)|(?<![A-Za-z0-9_\\\\])(\\\\)(Pimcore)(?![A-Za-z0-9_\\\\])/';

    private readonly RenameMap $map;

    public function __construct()
    {
        $this->map = RenameMap::default();
    }

    public function getRuleDefinition(): RuleDefinition
    {
        return new RuleDefinition('Rename Pimcore class names to the Catlyn ones', [
            new CodeSample(
                <<<'CODE_SAMPLE'
use Pimcore\Bundle\AdminBundle\PimcoreAdminBundle;
use Pimcore\Model\DataObject;

/** @var \Pimcore\Model\DataObject\Product $product */
$bundle = new PimcoreAdminBundle();
$list = new DataObject\Product\Listing();
CODE_SAMPLE,
                <<<'CODE_SAMPLE'
use Catlyn\Bundle\AdminBundle\CatlynAdminBundle;
use Catlyn\Model\DataObject;

/** @var \Catlyn\Model\DataObject\Product $product */
$bundle = new CatlynAdminBundle();
$list = new DataObject\Product\Listing();
CODE_SAMPLE
            ),
        ]);
    }

    /**
     * @return array<class-string<Node>>
     */
    public function getNodeTypes(): array
    {
        return [Node::class];
    }

    public function refactor(Node $node): ?Node
    {
        $changed = $this->refactorDocComment($node);
        $result = match (true) {
            $node instanceof Use_ => $this->refactorUse($node),
            $node instanceof GroupUse => $this->refactorGroupUse($node),
            $node instanceof Name => $this->refactorName($node),
            default => null,
        };

        return $result ?? ($changed ? $node : null);
    }

    private function refactorDocComment(Node $node): bool
    {
        $doc = $node->getDocComment();
        if ($doc === null || !str_contains($doc->getText(), 'Pimcore')) {
            return false;
        }
        $text = (string) preg_replace_callback(self::DOC_NAME, function (array $m): string {
            $prefix = ($m[1] ?? '') . ($m[3] ?? '');
            $name = ($m[2] ?? '') !== '' ? $m[2] : $m[4];
            $new = $this->map->renameClass($name);

            return $new === null ? $m[0] : $prefix . $new;
        }, $doc->getText());
        if ($text === $doc->getText()) {
            return false;
        }
        $node->setDocComment(new Doc($text, $doc->getStartLine(), $doc->getStartFilePos(), $doc->getStartTokenPos(), $doc->getEndLine(), $doc->getEndFilePos(), $doc->getEndTokenPos()));

        return true;
    }

    private function refactorUse(Use_ $node): ?Node
    {
        if ($node->type !== Use_::TYPE_NORMAL && $node->type !== Use_::TYPE_UNKNOWN) {
            return null;
        }
        $changed = false;
        foreach ($node->uses as $use) {
            $new = $this->map->renameClass($use->name->toString());
            if ($new !== null && $new !== $use->name->toString()) {
                $use->name = new Name($new, $use->name->getAttributes());
                $changed = true;
            }
        }

        return $changed ? $node : null;
    }

    private function refactorGroupUse(GroupUse $node): ?Node
    {
        $prefix = $node->prefix->toString();
        $newPrefix = $this->map->renameClass($prefix);
        if ($newPrefix === null) {
            return null;
        }
        foreach ($node->uses as $use) {
            $newFull = $this->map->renameClass($prefix . '\\' . $use->name->toString());
            if ($newFull !== null && str_starts_with($newFull, $newPrefix . '\\')) {
                $use->name = new Name(substr($newFull, strlen($newPrefix) + 1), $use->name->getAttributes());
            }
        }
        $node->prefix = new Name($newPrefix, $node->prefix->getAttributes());

        return $node;
    }

    private function refactorName(Name $node): ?Node
    {
        // Rector hands names over fully qualified, with the name as written in "originalName"
        $original = $node->getAttribute('originalName');
        if ($node instanceof FullyQualified) {
            $old = $node->toString();
            if (!$original instanceof Name || $original instanceof FullyQualified) {
                $new = $this->map->renameClass($old);

                return $new === null || $new === $old ? null : new FullyQualified($new, $this->attributes($node));
            }
        } else {
            $resolved = $node->getAttribute('resolvedName');
            if (!$resolved instanceof Name) {
                return null;
            }
            $old = $resolved->toString();
            $original = $node;
        }
        $new = $this->map->renameClass($old);
        if ($new === null || $new === $old) {
            return null;
        }
        // the use statement was renamed too: only the segments that come from the class name change
        $parts = $original->getParts();
        $count = count($parts);
        $oldParts = explode('\\', $old);
        $newParts = explode('\\', $new);
        if (count($newParts) < $count || count($oldParts) < $count) {
            return new FullyQualified($new, $this->attributes($node));
        }
        $candidate = array_slice($newParts, -$count);
        if ($parts[0] !== array_slice($oldParts, -$count)[0]) {
            // imported under an alias: the alias stays
            $candidate[0] = $parts[0];
        }
        if ($candidate === $parts) {
            // keep the name as written
            return $node instanceof FullyQualified ? new Name($parts, $this->attributes($node)) : null;
        }

        return new Name($candidate, $this->attributes($node));
    }

    /**
     * @return array<string, mixed> the position attributes, without the printer's original node
     */
    private function attributes(Node $node): array
    {
        $attributes = $node->getAttributes();
        unset($attributes['origNode']);

        return $attributes;
    }
}
