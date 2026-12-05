<?php
declare(strict_types=1);

/**
 * Catlyn
 *
 * This source file is available under two different licenses:
 * - GNU General Public License version 3 (GPLv3)
 * - Pimcore Commercial License (PCL)
 * Full copyright and license information is available in
 * LICENSE.md which is distributed with this source code.
 *
 *  @copyright  Copyright (c) Pimcore GmbH (http://www.pimcore.org)
 *  @license    http://www.pimcore.org/license     GPLv3 and PCL
 */

namespace Catlyn\Bundle\AdminBundle\Controller\GDPR;

use Catlyn\Bundle\AdminBundle\Controller\AdminAbstractController;
use Catlyn\Bundle\AdminBundle\GDPR\DataProvider\CatlynUsers;
use Catlyn\Controller\KernelControllerEventInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Event\ControllerEvent;
use Symfony\Component\Routing\Annotation\Route;

/**
 * Class CatlynUsersController
 *
 * @Route("/catlyn-users")
 *
 * @internal
 */
class CatlynUsersController extends AdminAbstractController implements KernelControllerEventInterface
{
    public function onKernelControllerEvent(ControllerEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }

        $this->checkActionPermission($event, 'gdpr_data_extractor');
    }

    /**
     * @Route("/search-users", name="catlyn_admin_gdpr_catlynusers_searchusers", methods={"GET"})
     */
    public function searchUsersAction(Request $request, CatlynUsers $catlynUsers): JsonResponse
    {
        $allParams = array_merge($request->request->all(), $request->query->all());

        $result = $catlynUsers->searchData(
            (int)$allParams['id'],
            strip_tags($allParams['firstname']),
            strip_tags($allParams['lastname']),
            strip_tags($allParams['email']),
            (int)$allParams['start'],
            (int)$allParams['limit'],
            $allParams['sort'] ?? null
        );

        return $this->adminJson($result);
    }

    /**
     * @Route("/export-user-data", name="catlyn_admin_gdpr_catlynusers_exportuserdata", methods={"GET"})
     */
    public function exportUserDataAction(Request $request, CatlynUsers $catlynUsers): JsonResponse
    {
        $this->checkPermission('users');
        $userData = $catlynUsers->getExportData((int)$request->get('id'));

        $json = $this->encodeJson($userData, [], JsonResponse::DEFAULT_ENCODING_OPTIONS | JSON_PRETTY_PRINT);
        $jsonResponse = new JsonResponse($json, 200, [
            'Content-Disposition' => 'attachment; filename="export-userdata-' . $userData['id'] . '.json"',
        ], true);

        return $jsonResponse;
    }
}
