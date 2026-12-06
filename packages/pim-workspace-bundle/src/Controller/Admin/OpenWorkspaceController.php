<?php

declare(strict_types=1);

namespace Vezo\PimWorkspaceBundle\Controller\Admin;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\Routing\Annotation\Route;

/**
 * Lets the classic admin open the workspace without knowing the configured prefix.
 */
class OpenWorkspaceController extends AbstractController
{
    #[Route('/admin/vezo-pim-workspace', name: 'vezo_pim_workspace_open', methods: ['GET'])]
    public function open(string $routePrefix): RedirectResponse
    {
        return $this->redirect($routePrefix);
    }
}
