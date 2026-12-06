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

namespace Catlyn\Db;

use Doctrine\DBAL\Query\Expression\CompositeExpression;
use Doctrine\DBAL\Query\QueryBuilder as DoctrineQueryBuilder;

/**
 * DBAL 4 has no getters for the parts of a query. Listings need some of them
 * to build their count query, so this builder remembers them as they are set.
 */
class QueryBuilder extends DoctrineQueryBuilder
{
    /** @var string[] */
    private array $selectParts = [];

    /** @var list<array{table: string, alias: string|null}> */
    private array $fromParts = [];

    private bool $isDistinct = false;

    private bool $hasGroupBy = false;

    private bool $hasHaving = false;

    private ?string $countWrappedSql = null;

    public function select(string ...$expressions): self
    {
        $this->selectParts = $expressions;

        return parent::select(...$expressions);
    }

    public function addSelect(string $expression, string ...$expressions): self
    {
        array_push($this->selectParts, $expression, ...$expressions);

        return parent::addSelect($expression, ...$expressions);
    }

    public function distinct(bool $distinct = true): self
    {
        $this->isDistinct = $distinct;

        return parent::distinct($distinct);
    }

    public function from(string $table, ?string $alias = null): self
    {
        $this->fromParts[] = ['table' => $table, 'alias' => $alias];

        return parent::from($table, $alias);
    }

    public function groupBy(string $expression, string ...$expressions): self
    {
        $this->hasGroupBy = true;

        return parent::groupBy($expression, ...$expressions);
    }

    public function addGroupBy(string $expression, string ...$expressions): self
    {
        $this->hasGroupBy = true;

        return parent::addGroupBy($expression, ...$expressions);
    }

    public function resetGroupBy(): self
    {
        $this->hasGroupBy = false;

        return parent::resetGroupBy();
    }

    public function having(string|CompositeExpression $predicate, string|CompositeExpression ...$predicates): self
    {
        $this->hasHaving = true;

        return parent::having($predicate, ...$predicates);
    }

    public function andHaving(string|CompositeExpression $predicate, string|CompositeExpression ...$predicates): self
    {
        $this->hasHaving = true;

        return parent::andHaving($predicate, ...$predicates);
    }

    public function orHaving(string|CompositeExpression $predicate, string|CompositeExpression ...$predicates): self
    {
        $this->hasHaving = true;

        return parent::orHaving($predicate, ...$predicates);
    }

    public function resetHaving(): self
    {
        $this->hasHaving = false;

        return parent::resetHaving();
    }

    /**
     * @return string[]
     */
    public function getSelectParts(): array
    {
        return $this->selectParts;
    }

    /**
     * @return list<array{table: string, alias: string|null}>
     */
    public function getFromParts(): array
    {
        return $this->fromParts;
    }

    public function isDistinct(): bool
    {
        return $this->isDistinct;
    }

    public function hasGroupBy(): bool
    {
        return $this->hasGroupBy;
    }

    public function hasHaving(): bool
    {
        return $this->hasHaving;
    }

    /**
     * Turns the query into SELECT COUNT(*) FROM (<current query>) XYZ.
     */
    public function wrapInCount(): void
    {
        $this->countWrappedSql = 'SELECT COUNT(*) FROM (' . parent::getSQL() . ') XYZ';
    }

    public function getSQL(): string
    {
        return $this->countWrappedSql ?? parent::getSQL();
    }
}
