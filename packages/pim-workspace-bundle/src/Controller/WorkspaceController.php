<?php

declare(strict_types=1);

namespace Vezo\PimWorkspaceBundle\Controller;

use Catlyn\Bundle\AdminBundle\Security\CsrfProtectionHandler;
use Catlyn\Security\User\User as SecurityUser;
use Catlyn\Tool;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\Routing\Annotation\Route;
use Vezo\PimWorkspaceBundle\Security\Permissions;

/**
 * Serves the single-page app. Every non-API path under the prefix returns the same shell.
 */
class WorkspaceController extends AbstractController
{
    private const MANIFEST = '/../../public/build/.vite/manifest.json';
    private const ENTRY = 'src/main.tsx';

    #[Route('', name: 'vezo_pim_workspace', methods: ['GET'])]
    #[Route('/{path}', name: 'vezo_pim_workspace_path', requirements: ['path' => '(?!api/).*'], methods: ['GET'])]
    public function app(Request $request, CsrfProtectionHandler $csrf, string $appTitle, string $routePrefix, int $defaultPageSize, array $frontendExtensions): Response
    {
        $this->denyAccessUnlessGranted('ROLE_CATLYN_USER');
        $securityUser = $this->getUser();
        if (!$securityUser instanceof SecurityUser) {
            throw new AccessDeniedHttpException();
        }
        $user = $securityUser->getUser();
        if (!$user->isAllowed(Permissions::ACCESS)) {
            throw new AccessDeniedHttpException('No access to the product workspace.');
        }

        $session = $request->getSession();
        if (!$csrf->getCsrfToken($session)) {
            $csrf->regenerateCsrfToken($session);
        }

        $permissions = [];
        foreach (Permissions::ALL as $key) {
            $permissions[$key] = $user->isAllowed($key);
        }

        return $this->render('@VezoPimWorkspace/workspace.html.twig', [
            'title' => $appTitle,
            'assets' => $this->assets(),
            'bootstrap' => [
                'title' => $appTitle,
                'basePath' => $routePrefix,
                'apiBase' => $routePrefix . '/api/v1',
                'adminUrl' => '/admin',
                'csrfToken' => $csrf->getCsrfToken($session),
                'locales' => Tool::getValidLanguages(),
                'defaultPageSize' => $defaultPageSize,
                'extensions' => array_values($frontendExtensions),
                'user' => [
                    'id' => $user->getId(),
                    'name' => $user->getName(),
                    'displayName' => trim($user->getFirstname() . ' ' . $user->getLastname()) ?: $user->getName(),
                    'email' => $user->getEmail(),
                    'language' => $user->getLanguage() ?: 'en',
                    'admin' => $user->isAdmin(),
                    'permissions' => $permissions,
                ],
            ],
        ]);
    }

    /** JS/CSS files of the Vite build for the entry point. */
    private function assets(): array
    {
        $file = __DIR__ . self::MANIFEST;
        if (!is_file($file)) {
            return ['js' => [], 'css' => [], 'missing' => true];
        }
        $manifest = json_decode((string) file_get_contents($file), true);
        $entry = $manifest[self::ENTRY] ?? null;
        $base = '/bundles/vezopimworkspace/build/';

        return [
            'js' => $entry ? [$base . $entry['file']] : [],
            'css' => array_map(static fn ($css) => $base . $css, $entry['css'] ?? []),
            'missing' => $entry === null,
        ];
    }
}
