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

namespace Catlyn\Bundle\AdminBundle\Controller\Admin\DataObject;

use Catlyn\Bundle\AdminBundle\Controller\AdminAbstractController;
use Catlyn\Http\RequestParams;
use Catlyn\Model\DataObject\Data\QuantityValue;
use Catlyn\Model\DataObject\QuantityValue\Service as QuantityValueService;
use Catlyn\Model\DataObject\QuantityValue\Unit;
use Catlyn\Model\DataObject\QuantityValue\UnitConversionService;
use Catlyn\Model\Translation;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 *
 * @internal
 */
#[Route(path: '/quantity-value', name: 'catlyn_admin_dataobject_quantityvalue_')]
class QuantityValueController extends AdminAbstractController
{
    public function __construct(protected QuantityValueService $service)
    {
    }

    #[Route(path: '/unit-import', name: 'unitimport', methods: ['POST', 'PUT'])]
    public function unitImportAction(Request $request): JsonResponse
    {
        $json = file_get_contents($_FILES['Filedata']['tmp_name']);
        $success = $this->service->importDefinitionFromJson($json);
        $response = $this->adminJson(['success' => $success]);
        $response->headers->set('Content-Type', 'text/html');

        return $response;
    }

    #[Route(path: '/unit-export', name: 'unitexport', methods: ['GET'])]
    public function unitExportAction(Request $request): Response
    {
        $result = $this->service->generateDefinitionJson();
        $response = new Response($result);
        $response->headers->set('Content-Type', 'application/json');
        $response->headers->set('Content-Disposition', 'attachment;filename="quantityvalue_unit_export.json"');

        return $response;
    }

    /**
     *
     * @throws \Exception
     */
    #[Route(path: '/unit-proxy', name: 'unitproxyget', methods: ['GET'])]
    public function unitProxyGetAction(Request $request): JsonResponse
    {
        $this->checkPermission('quantityValueUnits');

        $list = new Unit\Listing();

        $order = ['ASC', 'ASC', 'ASC'];
        $orderKey = ['baseunit', 'factor', 'abbreviation'];

        $allParams = array_merge($request->request->all(), $request->query->all());
        $sortingSettings = \Catlyn\Bundle\AdminBundle\Helper\QueryParams::extractSortingSettings($allParams);

        // Prepend user-requested sorting settings but keep the others to keep secondary order of quantity values in respective order
        if ($sortingSettings['orderKey']) {
            array_unshift($orderKey, $sortingSettings['orderKey']);
        }
        if ($sortingSettings['order']) {
            array_unshift($order, $sortingSettings['order']);
        }

        $list->setOrder($order);
        $list->setOrderKey($orderKey);

        $list->setLimit((int)RequestParams::get($request, 'limit', 25));
        $list->setOffset((int)RequestParams::get($request, 'start', 0));

        $condition = '1 = 1';
        if (RequestParams::get($request, 'filter')) {
            $filterString = RequestParams::get($request, 'filter');
            $filters = json_decode($filterString);
            $db = \Catlyn\Db::get();
            foreach ($filters as $f) {
                if ($f->type == 'string') {
                    $condition .= ' AND ' . \Catlyn\Db\Helper::quoteIdentifier($db, $f->property) . ' LIKE ' . $db->quote('%' . $f->value . '%');
                } elseif ($f->type == 'numeric') {
                    $operator = $this->getOperator($f->comparison);
                    $condition .= ' AND ' . \Catlyn\Db\Helper::quoteIdentifier($db, $f->property) . ' ' . $operator . ' ' . $db->quote((string) $f->value);
                }
            }
            $list->setCondition($condition);
        }

        $units = [];
        foreach ($list->getUnits() as $u) {
            $units[] = $u->getObjectVars();
        }

        return $this->adminJson(['data' => $units, 'success' => true, 'total' => $list->getTotalCount()]);
    }

    /**
     *
     * @throws \Exception
     */
    #[Route(path: '/unit-proxy', name: 'unitproxy', methods: ['POST', 'PUT'])]
    public function unitProxyAction(Request $request): JsonResponse
    {
        $this->checkPermission('quantityValueUnits');

        if (RequestParams::get($request, 'data')) {
            if (RequestParams::get($request, 'xaction') == 'destroy') {
                $data = json_decode(RequestParams::get($request, 'data'), true);
                $id = $data['id'];
                $unit = \Catlyn\Model\DataObject\QuantityValue\Unit::getById($id);
                if (!empty($unit)) {
                    $unit->delete();

                    return $this->adminJson(['data' => [], 'success' => true]);
                } else {
                    throw new \Exception('Unit with id ' . $id . ' not found.');
                }
            } elseif (RequestParams::get($request, 'xaction') == 'update') {
                $data = json_decode(RequestParams::get($request, 'data'), true);
                $unit = Unit::getById($data['id']);
                if (!empty($unit)) {
                    if (($data['baseunit'] ?? null) == -1) {
                        $data['baseunit'] = null;
                    }
                    $unit->setValues($data);
                    $unit->save();

                    return $this->adminJson(['data' => $unit->getObjectVars(), 'success' => true]);
                } else {
                    throw new \Exception('Unit with id ' . $data['id'] . ' not found.');
                }
            } elseif (RequestParams::get($request, 'xaction') == 'create') {
                $data = json_decode(RequestParams::get($request, 'data'), true);
                if (isset($data['baseunit']) && $data['baseunit'] === -1) {
                    $data['baseunit'] = null;
                }

                $id = $data['id'];
                if (Unit::getById($id)) {
                    throw new \Exception('unit with ID [' . $id . '] already exists');
                }

                if (mb_strlen($id) > 50) {
                    throw new \Exception('The maximal character length for the unit ID is 50 characters, the provided ID has ' . mb_strlen($id) . ' characters.');
                }

                $unit = new Unit();
                $unit->setValues($data);
                $unit->save();

                return $this->adminJson(['data' => $unit->getObjectVars(), 'success' => true]);
            }
        }

        return $this->adminJson(['success' => false]);
    }

    private function getOperator(string $comparison): string
    {
        $mapper = [
            'lt' => '<',
            'gt' => '>',
            'eq' => '=',
        ];

        return $mapper[$comparison];
    }

    #[Route(path: '/unit-list', name: 'unitlist', methods: ['GET'])]
    public function unitListAction(Request $request): JsonResponse
    {
        $list = new Unit\Listing();
        $list->setOrderKey(['baseunit', 'factor', 'abbreviation']);
        $list->setOrder(['ASC', 'ASC', 'ASC']);
        if (RequestParams::get($request, 'filter')) {
            $array = explode(',', RequestParams::get($request, 'filter'));
            $quotedArray = [];
            $db = \Catlyn\Db::get();
            foreach ($array as $a) {
                $quotedArray[] = $db->quote($a);
            }
            $string = implode(',', $quotedArray);
            $list->setCondition('id IN (' . $string . ')');
        }

        $result = [];
        $units = $list->getUnits();
        foreach ($units as &$unit) {
            try {
                if ($unit->getAbbreviation()) {
                    $unit->setAbbreviation(Translation::getByKeyLocalized($unit->getAbbreviation(), Translation::DOMAIN_ADMIN,
                        true, true));
                }
                if ($unit->getLongname()) {
                    $unit->setLongname(Translation::getByKeyLocalized($unit->getLongname(), Translation::DOMAIN_ADMIN, true,
                        true));
                }
                $result[] = $unit->getObjectVars();
            } catch (\Exception $e) {
                // nothing to do ...
            }
        }

        return $this->adminJson(['data' => $result, 'success' => true, 'total' => $list->getTotalCount()]);
    }

    #[Route(path: '/convert', name: 'convert', methods: ['GET'])]
    public function convertAction(Request $request, UnitConversionService $conversionService): JsonResponse
    {
        $this->checkPermission('objects');

        $fromUnitId = RequestParams::get($request, 'fromUnit');
        $toUnitId = RequestParams::get($request, 'toUnit');

        $fromUnit = Unit::getById($fromUnitId);
        $toUnit = Unit::getById($toUnitId);
        if (!$fromUnit instanceof Unit || !$toUnit instanceof Unit) {
            return $this->adminJson(['success' => false]);
        }

        try {
            $convertedValue = $conversionService->convert(new QuantityValue(RequestParams::get($request, 'value'), $fromUnit), $toUnit);
        } catch (\Exception $e) {
            return $this->adminJson(['success' => false]);
        }

        return $this->adminJson(['value' => $convertedValue->getValue(), 'success' => true]);
    }

    #[Route(path: '/convert-all', name: 'convertall', methods: ['GET'])]
    public function convertAllAction(Request $request, UnitConversionService $conversionService): JsonResponse
    {
        $this->checkPermission('objects');

        $unitId = RequestParams::get($request, 'unit');

        $fromUnit = Unit::getById($unitId);
        if (!$fromUnit instanceof Unit) {
            return $this->adminJson(['success' => false]);
        }
        $baseUnit = $fromUnit->getBaseunit() ?? $fromUnit;

        $units = new Unit\Listing();
        $units->setCondition('baseunit = '.$units->quote($baseUnit->getId()).' AND id != '.$units->quote($fromUnit->getId()));

        $convertedValues = [];
        foreach ($units->getUnits() as $targetUnit) {
            try {
                $convertedValue = $conversionService->convert(new QuantityValue(RequestParams::get($request, 'value'), $fromUnit), $targetUnit);

                $convertedValues[] = ['unit' => $targetUnit->getAbbreviation(), 'unitName' => $targetUnit->getLongname(), 'value' => round($convertedValue->getValue(), 4)];
            } catch (\Exception $e) {
                return $this->adminJson(['success' => false, 'message' => $e->getMessage()]);
            }
        }

        return $this->adminJson(['value' => RequestParams::get($request, 'value'), 'fromUnit' => $fromUnit->getAbbreviation(), 'values' => $convertedValues, 'success' => true]);
    }
}
