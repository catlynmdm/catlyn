<?php

declare(strict_types=1);

namespace Vezo\PimWorkspaceBundle\Query;

use Symfony\Component\HttpFoundation\Request;

final class ListingRequest
{
    public function __construct(
        public readonly int $page = 1,
        public readonly int $pageSize = 50,
        public readonly ?string $sortField = null,
        public readonly string $sortDirection = 'asc',
        public readonly ?string $locale = null,
        /** @var string[]|null limit to these fields; null = configured columns */
        public readonly ?array $fields = null,
    ) {
    }

    public static function fromRequest(Request $request, int $defaultPageSize): self
    {
        $sort = (string) $request->query->get('sort', '');
        $direction = 'asc';
        if (str_starts_with($sort, '-')) {
            $direction = 'desc';
            $sort = substr($sort, 1);
        }
        $fields = $request->query->get('fields');

        return new self(
            page: max(1, $request->query->getInt('page', 1)),
            pageSize: min(500, max(1, $request->query->getInt('pageSize', $defaultPageSize))),
            sortField: $sort !== '' ? $sort : null,
            sortDirection: $direction,
            locale: $request->query->get('locale') ?: null,
            fields: $fields ? array_filter(explode(',', (string) $fields)) : null,
        );
    }
}
