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

namespace Catlyn\Bundle\AdminBundle\Controller\Admin;

use Catlyn\Bundle\AdminBundle\Controller\AdminAbstractController;
use Catlyn\Workflow\Manager;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Workflow\Registry;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * Read-only enumeration of the workflows currently registered in the container.
 * Lives next to the workflow transition endpoints but has no element guard so it
 * can be called from the Settings area.
 *
 * @internal
 */
#[Route(path: '/workflow-config')]
class WorkflowConfigController extends AdminAbstractController
{
    public function __construct(protected TranslatorInterface $translator)
    {
    }

    #[Route(path: '/list', name: 'catlyn_admin_workflowconfig_list', methods: ['GET'])]
    public function listAction(Manager $workflowManager, Registry $workflowRegistry): JsonResponse
    {
        $data = [];

        foreach ($workflowManager->getAllWorkflows() as $workflowName) {
            $config = $workflowManager->getWorkflowConfig($workflowName);

            $places = [];
            foreach ($workflowManager->getPlaceConfigsByWorkflowName($workflowName) as $placeConfig) {
                $places[] = [
                    'name' => $placeConfig->getPlace(),
                    'label' => $this->translator->trans($placeConfig->getLabel(), [], 'admin'),
                    'color' => $placeConfig->getColor() ?: null,
                ];
            }

            $transitions = [];
            $workflow = $workflowManager->getWorkflowByName($workflowName);
            if ($workflow !== null) {
                $seen = [];
                foreach ($workflow->getDefinition()->getTransitions() as $transition) {
                    if (isset($seen[$transition->getName()])) {
                        continue;
                    }
                    $seen[$transition->getName()] = true;

                    $options = $transition instanceof \Catlyn\Workflow\Transition ? $transition->getOptions() : [];

                    $transitions[] = [
                        'name' => $transition->getName(),
                        'label' => $this->translator->trans($options['label'] ?? $transition->getName(), [], 'admin'),
                        'from' => (array) $transition->getFroms(),
                        'to' => (array) $transition->getTos(),
                        'hasAssignmentNotification' => isset($options['assignmentNotification']),
                        'assigneeField' => $options['assignmentNotification']['assigneeField'] ?? null,
                    ];
                }
            }

            $data[] = [
                'name' => $workflowName,
                'label' => $this->translator->trans($config->getLabel(), [], 'admin'),
                'type' => $config->getType(),
                'supports' => [],
                'placeCount' => count($places),
                'transitionCount' => count($transitions),
                'places' => $places,
                'transitions' => $transitions,
            ];
        }

        return $this->adminJson([
            'success' => true,
            'data' => $data,
            'total' => count($data),
        ]);
    }
}
