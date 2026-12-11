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
use PhpParser\Node;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\NullsafeMethodCall;
use PhpParser\Node\Expr\NullsafePropertyFetch;
use PhpParser\Node\Expr\PropertyFetch;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Expr\StaticPropertyFetch;
use PhpParser\Node\Identifier;
use PhpParser\Node\PropertyItem;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\VarLikeIdentifier;
use Rector\Rector\AbstractRector;
use Symplify\RuleDocGenerator\ValueObject\CodeSample\CodeSample;
use Symplify\RuleDocGenerator\ValueObject\RuleDefinition;

/**
 * Renames the methods, properties and class constants of Pimcore classes that had "Pimcore" in
 * their name (setPimcoreSerializer() => setCatlynSerializer()), in calls and in overriding
 * declarations. These names only exist in Pimcore, so the rule matches them by name: the old
 * classes cannot be loaded any more to check the type.
 */
final class PimcoreMemberNameRector extends AbstractRector
{
    /** @var array<string, string> */
    private array $methods = [];

    /** @var array<string, string> */
    private array $properties = [];

    /** @var array<string, string> */
    private array $constants = [];

    public function __construct()
    {
        $map = RenameMap::default();
        foreach (['methods' => 'methods', 'properties' => 'properties', 'class_constants' => 'constants'] as $section => $target) {
            foreach ($map->get($section) as $renames) {
                foreach ($renames as $old => $new) {
                    $this->{$target}[$section === 'methods' ? strtolower($old) : $old] = $new;
                }
            }
        }
    }

    public function getRuleDefinition(): RuleDefinition
    {
        return new RuleDefinition('Rename Pimcore methods, properties and class constants that have Pimcore in their name', [
            new CodeSample('$this->setPimcoreSerializer($serializer);', '$this->setCatlynSerializer($serializer);'),
        ]);
    }

    /**
     * @return array<class-string<Node>>
     */
    public function getNodeTypes(): array
    {
        return [MethodCall::class, NullsafeMethodCall::class, StaticCall::class, ClassMethod::class, PropertyFetch::class, NullsafePropertyFetch::class, StaticPropertyFetch::class, PropertyItem::class, ClassConstFetch::class];
    }

    public function refactor(Node $node): ?Node
    {
        if ($node instanceof MethodCall || $node instanceof NullsafeMethodCall || $node instanceof StaticCall || $node instanceof ClassMethod) {
            if ($node->name instanceof Identifier && isset($this->methods[strtolower($node->name->toString())])) {
                $node->name = new Identifier($this->methods[strtolower($node->name->toString())], $node->name->getAttributes());

                return $node;
            }

            return null;
        }
        if ($node instanceof PropertyFetch || $node instanceof NullsafePropertyFetch) {
            if ($node->name instanceof Identifier && isset($this->properties[$node->name->toString()])) {
                $node->name = new Identifier($this->properties[$node->name->toString()], $node->name->getAttributes());

                return $node;
            }

            return null;
        }
        if ($node instanceof StaticPropertyFetch || $node instanceof PropertyItem) {
            if ($node->name instanceof VarLikeIdentifier && isset($this->properties[$node->name->toString()])) {
                $node->name = new VarLikeIdentifier($this->properties[$node->name->toString()], $node->name->getAttributes());

                return $node;
            }

            return null;
        }
        if ($node->name instanceof Identifier && isset($this->constants[$node->name->toString()])) {
            $node->name = new Identifier($this->constants[$node->name->toString()], $node->name->getAttributes());

            return $node;
        }

        return null;
    }
}
