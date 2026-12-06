<?php

declare(strict_types=1);

namespace Vezo\PimWorkspaceBundle\Controller\Api;

use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Vezo\PimWorkspaceBundle\Config\ClassConfigProvider;
use Vezo\PimWorkspaceBundle\Query\ListingRequest;
use Vezo\PimWorkspaceBundle\Query\ProductSearchInterface;

class ListingController extends AbstractApiController
{
    #[Route('/classes/{class}/objects', name: 'vezo_pim_api_listing', methods: ['GET'])]
    public function list(
        string $class,
        Request $request,
        ClassConfigProvider $configs,
        ProductSearchInterface $search,
        int $defaultPageSize,
    ): JsonResponse {
        $user = $this->guard($request);
        $schema = $this->schemaFor($class);
        $config = $configs->get($schema);

        $result = $search->search(
            $schema,
            $config,
            ListingRequest::fromRequest($request, $config['grid']['pageSize'] ?? $defaultPageSize)->with(['userId' => $user->getId()])
        );

        return $this->ok($result);
    }
}
