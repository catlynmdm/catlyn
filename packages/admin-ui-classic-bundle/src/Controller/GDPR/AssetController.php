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

namespace Catlyn\Bundle\AdminBundle\Controller\GDPR;

use Catlyn\Bundle\AdminBundle\Controller\AdminAbstractController;
use Catlyn\Bundle\AdminBundle\GDPR\DataProvider\Assets;
use Catlyn\Controller\KernelControllerEventInterface;
use Catlyn\Http\RequestParams;
use Catlyn\Model\Asset;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\ControllerEvent;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Class AssetController
 *
 *
 * @package GDPRDataExtractorBundle\Controller
 *
 * @internal
 */
#[Route(path: '/asset')]
class AssetController extends AdminAbstractController implements KernelControllerEventInterface
{
    public function onKernelControllerEvent(ControllerEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }

        $this->checkActionPermission($event, 'gdpr_data_extractor');
    }

    #[Route(path: '/search-assets', name: 'catlyn_admin_gdpr_asset_searchasset', methods: ['GET'])]
    public function searchAssetAction(Request $request, Assets $service): JsonResponse
    {
        $allParams = array_merge($request->request->all(), $request->query->all());

        $result = $service->searchData(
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
     *
     * @throws \Exception
     */
    #[Route(path: '/export', name: 'catlyn_admin_gdpr_asset_exportassets', methods: ['GET'])]
    public function exportAssetsAction(Request $request, Assets $service): Response
    {
        $asset = Asset::getById((int) RequestParams::get($request, 'id'));
        if (!$asset) {
            throw $this->createNotFoundException('Asset not found');
        }
        if (!$asset->isAllowed('view')) {
            throw $this->createAccessDeniedException('Export denied');
        }
        $exportResult = $service->doExportData($asset);

        return $exportResult;
    }
}
