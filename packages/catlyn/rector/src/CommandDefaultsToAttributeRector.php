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

use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\Attribute;
use PhpParser\Node\AttributeGroup;
use PhpParser\Node\Expr\StaticPropertyFetch;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Name\FullyQualified;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\Property;
use PhpParser\Node\VarLikeIdentifier;
use Rector\Rector\AbstractRector;
use Symplify\RuleDocGenerator\ValueObject\CodeSample\CodeSample;
use Symplify\RuleDocGenerator\ValueObject\RuleDefinition;

/**
 * Symfony 7 removed the static $defaultName and $defaultDescription of console commands. This
 * moves their values into #[AsCommand], removes the properties and replaces what still reads
 * them (->setDescription(self::$defaultDescription)) with the value itself. It also repairs an
 * #[AsCommand] attribute that names the same argument twice.
 */
final class CommandDefaultsToAttributeRector extends AbstractRector
{
    private const string AS_COMMAND = 'Symfony\Component\Console\Attribute\AsCommand';

    private const array PROPERTIES = ['defaultName' => 'name', 'defaultDescription' => 'description'];

    public function getRuleDefinition(): RuleDefinition
    {
        return new RuleDefinition('Move static $defaultName and $defaultDescription of commands into #[AsCommand]', [
            new CodeSample(
                <<<'CODE_SAMPLE'
class ImportCommand extends Command
{
    protected static $defaultName = 'app:import';
    protected static $defaultDescription = 'Imports products';

    protected function configure(): void
    {
        $this->setDescription(self::$defaultDescription);
    }
}
CODE_SAMPLE,
                <<<'CODE_SAMPLE'
#[\Symfony\Component\Console\Attribute\AsCommand(name: 'app:import', description: 'Imports products')]
class ImportCommand extends Command
{
    protected function configure(): void
    {
        $this->setDescription('Imports products');
    }
}
CODE_SAMPLE
            ),
        ]);
    }

    /**
     * @return array<class-string<Node>>
     */
    public function getNodeTypes(): array
    {
        return [Class_::class];
    }

    /**
     * @param Class_ $node
     */
    public function refactor(Node $node): ?Node
    {
        $changed = false;
        $attribute = $this->asCommand($node);
        if ($attribute !== null && $this->removeRepeatedArguments($attribute)) {
            $changed = true;
        }

        // the values: from the properties, else from the attribute
        $values = [];
        foreach ($node->stmts as $key => $stmt) {
            if (!$stmt instanceof Property || !$stmt->isStatic() || count($stmt->props) !== 1) {
                continue;
            }
            $name = $stmt->props[0]->name->toString();
            $default = $stmt->props[0]->default;
            if (isset(self::PROPERTIES[$name]) && $default instanceof String_) {
                $values[self::PROPERTIES[$name]] = $default->value;
                unset($node->stmts[$key]);
                $changed = true;
            }
        }
        if ($values === [] && $attribute === null) {
            return null;
        }
        if ($values !== []) {
            if ($attribute === null) {
                $attribute = new Attribute(new FullyQualified(self::AS_COMMAND));
                $node->attrGroups[] = new AttributeGroup([$attribute]);
            }
            foreach ($values as $argument => $value) {
                if ($this->argument($attribute, $argument) === null) {
                    $attribute->args[] = new Arg(new String_($value), false, false, [], new Identifier($argument));
                }
            }
        }
        foreach (['name', 'description'] as $argument) {
            $arg = $attribute !== null ? $this->argument($attribute, $argument) : null;
            if (!isset($values[$argument]) && $arg !== null && $arg->value instanceof String_) {
                $values[$argument] = $arg->value->value;
            }
        }

        $this->traverseNodesWithCallable($node->stmts, function (Node $inner) use ($values, &$changed): ?Node {
            if (!$inner instanceof StaticPropertyFetch || !$inner->class instanceof Name || !$inner->name instanceof VarLikeIdentifier
                || !in_array($inner->class->toLowerString(), ['self', 'static'], true)) {
                return null;
            }
            $argument = self::PROPERTIES[$inner->name->toString()] ?? null;
            if ($argument === null || !isset($values[$argument])) {
                return null;
            }
            $changed = true;

            return new String_($values[$argument]);
        });

        return $changed ? $node : null;
    }

    private function asCommand(Class_ $class): ?Attribute
    {
        foreach ($class->attrGroups as $group) {
            foreach ($group->attrs as $attribute) {
                if ($this->isName($attribute->name, self::AS_COMMAND) || $attribute->name->getLast() === 'AsCommand') {
                    return $attribute;
                }
            }
        }

        return null;
    }

    /**
     * The argument by name; "name" and "description" are also the first and second positional one.
     */
    private function argument(Attribute $attribute, string $name): ?Arg
    {
        $position = $name === 'name' ? 0 : ($name === 'description' ? 1 : -1);
        foreach ($attribute->args as $i => $arg) {
            if ($arg->name instanceof Identifier ? $arg->name->toString() === $name : $i === $position) {
                return $arg;
            }
        }

        return null;
    }

    /**
     * #[AsCommand(name: 'a', name: 'a')] does not compile: "Duplicate named parameter $name".
     */
    private function removeRepeatedArguments(Attribute $attribute): bool
    {
        $seen = [];
        $removed = false;
        foreach ($attribute->args as $i => $arg) {
            if (!$arg->name instanceof Identifier) {
                continue;
            }
            if (isset($seen[$arg->name->toString()])) {
                unset($attribute->args[$i]);
                $removed = true;
            }
            $seen[$arg->name->toString()] = true;
        }
        $attribute->args = array_values($attribute->args);

        return $removed;
    }
}
