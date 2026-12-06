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

namespace Catlyn\Bundle\SimpleBackendSearchBundle\Controller;

use Catlyn\Controller\UserAwareController;
use Catlyn\Model\DataObject;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;

class DataObjectController extends UserAwareController
{
    /**
     * @Route("/relation-objects-list", name="catlyn_bundle_search_dataobject_relation_objects_list", methods={"GET"})
     */
    public function optionsAction(Request $request): JsonResponse
    {
        $fieldConfig = json_decode($request->query->getString('fieldConfig'), true);

        $options = [];
        $classes = [];
        if (count($fieldConfig['classes']) > 0) {
            foreach ($fieldConfig['classes'] as $classData) {
                $classes[] = $classData['classes'];
            }
        }

        $visibleFields = is_array($fieldConfig['visibleFields']) ? $fieldConfig['visibleFields'] : explode(',', $fieldConfig['visibleFields']);

        if (!$visibleFields) {
            $visibleFields = ['id', 'fullpath', 'classname'];
        }

        $searchRequest = $request;
        if ($fieldConfig['fieldtype'] === 'manyToOneRelation') {
            $types = [];
            $subtypes = [];
            if ($fieldConfig['documentsAllowed']) {
                $types[] = 'document';
                foreach ($fieldConfig['documentTypes'] as $documentTypes) {
                    $subtypes[] = $documentTypes['documentTypes'];
                }
            }
            if ($fieldConfig['assetsAllowed']) {
                $types[] = 'asset';
                foreach ($fieldConfig['assetTypes'] as $assetTypes) {
                    $subtypes[] = $assetTypes['assetTypes'];
                }
            }
            if ($fieldConfig['objectsAllowed']) {
                $types[] = 'object';
                $subtypes[] = 'object';
                $subtypes[] = 'variant';
            }
            $searchRequest->request->set('type', implode(',', $types));
            $searchRequest->request->set('subtype', implode(',', $subtypes));
        } else {
            $searchRequest->request->set('type', 'object');
            $searchRequest->request->set('subtype', 'object,variant');
        }
        $searchRequest->request->set('class', implode(',', $classes));
        $searchRequest->request->set('fields', $visibleFields);

        $searchRequest->attributes->set('unsavedChanges', $request->query->getString('unsavedChanges'));
        $res = $this->forward(SearchController::class.'::findAction', ['request' => $searchRequest]);
        $objects = json_decode($res->getContent(), true)['data'];

        if ($request->query->has('data')) {
            $dataArray = json_decode($request->query->getString('data'), true);
            if (is_array($dataArray)) {
                foreach ($dataArray as $preSelectedElement) {
                    if (isset($preSelectedElement['id'], $preSelectedElement['type'])) {
                        $objects[] = ['id' => $preSelectedElement['id'], 'type' => $preSelectedElement['type']];
                    }
                }
            }
        }

        foreach ($objects as $objectData) {
            $option = [
                'id' => $objectData['id'],
                'type' => $objectData['type'],
            ];

            $visibleFieldValues = [];
            foreach ($visibleFields as $visibleField) {
                if (isset($objectData[$visibleField])) {
                    $visibleFieldValues[] = $objectData[$visibleField];
                } else {
                    $fallbackValues = DataObject\Localizedfield::getGetFallbackValues();
                    DataObject\Localizedfield::setGetFallbackValues(true);

                    $visibleFieldValue = DataObject\Service::useInheritedValues(true, static function () use ($objectData, $visibleField, $classes) {
                        $object = DataObject\Concrete::getById($objectData['id']);
                        if (!$object instanceof DataObject\Concrete) {
                            return null;
                        }

                        $getter = 'get'.ucfirst($visibleField);
                        $visibleFieldValue = $object->$getter();
                        if (count($classes) > 1 && $visibleField == 'key') {
                            $visibleFieldValue .= ' ('.$object->getClassName().')';
                        }

                        return $visibleFieldValue;
                    });
                    if (!$visibleFieldValue) {
                        continue;
                    }
                    $visibleFieldValues[] = $visibleFieldValue;

                    DataObject\Localizedfield::setGetFallbackValues($fallbackValues);
                }
            }

            $option['label'] = implode(', ', $visibleFieldValues);

            $options[] = $option;
        }

        return new JsonResponse($options);
    }
}
