<?php

declare(strict_types=1);

namespace Vezo\PimWorkspaceBundle\Query;

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\ParameterType;
use Doctrine\DBAL\Query\QueryBuilder;

/**
 * What a field type gets to build its WHERE part: quoted columns and bound
 * parameters only, so no value ever ends up in the SQL string.
 */
final class FilterContext
{
    private static int $counter = 0;

    public function __construct(
        private QueryBuilder $qb,
        private Connection $db,
        private string $alias = 'o',
    ) {
    }

    public function withAlias(string $alias): self
    {
        return $alias === $this->alias ? $this : new self($this->qb, $this->db, $alias);
    }

    public function column(string $name): string
    {
        return $this->alias . '.' . $this->db->quoteIdentifier($name);
    }

    public function param(mixed $value, ParameterType|int $type = ParameterType::STRING): string
    {
        return $this->qb->createNamedParameter($value, $type, ':f' . (++self::$counter));
    }

    public function listParam(array $values, bool $numeric = false): string
    {
        return $this->qb->createNamedParameter(
            array_values($values),
            $numeric ? Connection::PARAM_INT_ARRAY : Connection::PARAM_STR_ARRAY,
            ':f' . (++self::$counter)
        );
    }

    public function where(string $expression): void
    {
        $this->qb->andWhere($expression);
    }

    public static function like(string $value): string
    {
        return addcslashes($value, '\\%_');
    }
}
