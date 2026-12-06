<?php

declare(strict_types=1);

namespace Vezo\PimWorkspaceBundle\Controller\Api;

use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Vezo\PimWorkspaceBundle\Config\ClassConfigProvider;
use Vezo\PimWorkspaceBundle\Query\ListingRequest;
use Vezo\PimWorkspaceBundle\Query\ListingService;

class ListingController extends AbstractApiController
{
    #[Route('/classes/{class}/objects', name: 'vezo_pim_api_listing', methods: ['GET'])]
    public function list(
        string $class,
        Request $request,
        ClassConfigProvider $configs,
        ListingService $listing,
        int $defaultPageSize,
    ): JsonResponse {
        $this->guard($request);
        $schema = $this->schemaFor($class);
        $config = $configs->get($schema);

        $result = $listing->fetch(
            $schema,
            $config,
            ListingRequest::fromRequest($request, $config['grid']['pageSize'] ?? $defaultPageSize)
        );

        return $this->ok($result);
    }
}
