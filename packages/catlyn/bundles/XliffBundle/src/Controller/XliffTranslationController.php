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

namespace Catlyn\Bundle\XliffBundle\Controller;

use Exception;
use Catlyn\Bundle\XliffBundle\ExportService\Exporter\ExporterInterface;
use Catlyn\Bundle\XliffBundle\ExportService\ExportServiceInterface;
use Catlyn\Bundle\XliffBundle\ImportDataExtractor\ImportDataExtractorInterface;
use Catlyn\Bundle\XliffBundle\ImporterService\ImporterServiceInterface;
use Catlyn\Bundle\XliffBundle\TranslationItemCollection\TranslationItemCollection;
use Catlyn\Controller\Traits\JsonHelperTrait;
use Catlyn\Controller\UserAwareController;
use Catlyn\Logger;
use Catlyn\Model\DataObject\Concrete;
use Catlyn\Model\Document;
use Catlyn\Model\Element;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;
use Symfony\Component\Routing\Attribute\Route;

#[Route(path: '/translation')]
class XliffTranslationController extends UserAwareController
{
    use JsonHelperTrait;

    /**
     *
     * @throws Exception
     */
    #[Route(path: '/xliff-export', name: 'catlyn_bundle_xliff_translation_xliffexport', methods: ['POST'])]
    public function xliffExportAction(Request $request, ExportServiceInterface $exportService): JsonResponse
    {
        $this->checkPermission('xliff_import_export');

        $id = $request->request->getString('id');
        $data = $this->decodeJson($request->request->getString('data'));
        $source = $request->request->getString('source');
        $target = $request->request->getString('target');

        $translationItems = new TranslationItemCollection();

        $user = $this->getCatlynUser();

        foreach ($data as $el) {
            $element = Element\Service::getElementById((string) ($el['type'] ?? ''), (int) ($el['id'] ?? 0));
            if (!$element instanceof Element\ElementInterface) {
                continue;
            }

            // only export what the user may see; the job list also contains children and relations
            if (!$element->isAllowed('view', $user)) {
                Logger::info(sprintf('XLIFF export: skipped %s %d, the user has no view permission', Element\Service::getElementType($element), $element->getId()));

                continue;
            }

            $translationItems->addCatlynElement($element);
        }

        $exportService->exportTranslationItems($translationItems, $source, [$target], $id);

        return $this->jsonResponse([
            'success' => true,
        ]);
    }

    #[Route(path: '/xliff-export-download', name: 'catlyn_bundle_xliff_translation_exportdownload', methods: ['GET'])]
    public function xliffExportDownloadAction(Request $request, ExporterInterface $translationExporter, ExportServiceInterface $exportService): BinaryFileResponse
    {
        $this->checkPermission('xliff_import_export');

        $id = $request->query->getString('id');
        $exportFile = $exportService->getTranslationExporter()->getExportFilePath($id);

        $response = new BinaryFileResponse($exportFile);
        $response->headers->set('Content-Type', $translationExporter->getContentType());
        $response->setContentDisposition(ResponseHeaderBag::DISPOSITION_ATTACHMENT, basename($exportFile));
        $response->deleteFileAfterSend(true);

        return $response;
    }

    /**
     *
     * @throws Exception
     */
    #[Route(path: '/xliff-import-upload', name: 'catlyn_bundle_xliff_translation_xliffimportupload', methods: ['POST'])]
    public function xliffImportUploadAction(Request $request, ImportDataExtractorInterface $importDataExtractor): JsonResponse
    {
        $this->checkPermission('xliff_import_export');

        $jobs = [];
        $id = uniqid();
        $importFile = $importDataExtractor->getImportFilePath($id);
        copy($_FILES['file']['tmp_name'], $importFile);

        $steps = $importDataExtractor->countSteps($id);

        for ($i = 0; $i < $steps; $i++) {
            $jobs[] = [[
                'url' => $this->generateUrl('catlyn_bundle_xliff_translation_xliffimportelement'),
                'method' => 'POST',
                'params' => [
                    'id' => $id,
                    'step' => $i,
                ],
            ]];
        }

        $response = $this->jsonResponse([
            'success' => true,
            'jobs' => $jobs,
            'id' => $id,
        ]);
        // set content-type to text/html, otherwise (when application/json is sent) chrome will complain in
        // Ext.form.Action.Submit and mark the submission as failed
        $response->headers->set('Content-Type', 'text/html');

        return $response;
    }

    /**
     *
     * @throws Exception
     */
    #[Route(path: '/xliff-import-element', name: 'catlyn_bundle_xliff_translation_xliffimportelement', methods: ['POST'])]
    public function xliffImportElementAction(Request $request, ImportDataExtractorInterface $importDataExtractor, ImporterServiceInterface $importerService): JsonResponse
    {
        $this->checkPermission('xliff_import_export');

        $id = $request->request->getString('id');
        $step = $request->request->getInt('step');

        try {
            $attributeSet = $importDataExtractor->extractElement($id, $step);
            if ($attributeSet) {
                $element = $attributeSet->getTranslationItem()->getElement();
                if (!$this->isImportAllowed($element)) {
                    throw $this->createAccessDeniedHttpException(sprintf(
                        'Missing permission to change %s %d',
                        Element\Service::getElementType($element),
                        $element->getId()
                    ));
                }

                $importerService->import($attributeSet);
            } else {
                Logger::warning(sprintf('Could not resolve element %s', $id));
            }
        } catch (Exception $e) {
            Logger::err($e->getMessage());

            return $this->jsonResponse([
                'success' => false,
                'message' => $e->getMessage(),
            ]);
        }

        return $this->jsonResponse([
            'success' => true,
        ]);
    }

    /**
     * Saving a translated element changes it, and changes a published element live.
     */
    private function isImportAllowed(Element\ElementInterface $element): bool
    {
        $user = $this->getCatlynUser();

        if (!$element->isAllowed('save', $user)) {
            return false;
        }

        $published = ($element instanceof Document || $element instanceof Concrete) && $element->isPublished();

        return !$published || $element->isAllowed('publish', $user);
    }
}
