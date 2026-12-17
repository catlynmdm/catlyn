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
use Catlyn\Bundle\AdminBundle\Service\Workflow\ActionsButtonService;
use Catlyn\Controller\KernelControllerEventInterface;
use Catlyn\Http\RequestParams;
use Catlyn\Model\Asset;
use Catlyn\Model\DataObject;
use Catlyn\Model\DataObject\Concrete as ConcreteObject;
use Catlyn\Model\Document;
use Catlyn\Model\Element\ValidationException;
use Catlyn\Tool\Console;
use Catlyn\Model\User;
use Catlyn\Model\Workflow\TransitionLog;
use Catlyn\Workflow\Manager;
use Catlyn\Workflow\Notes\CustomHtmlServiceInterface;
use Catlyn\Workflow\Place\StatusInfo;
use Catlyn\Workflow\Transition;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\ControllerEvent;
use Symfony\Component\Process\Process;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\RouterInterface;
use Symfony\Component\Workflow\Registry;
use Symfony\Component\Workflow\WorkflowInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 *
 * @internal
 */
#[Route(path: '/workflow')]
class WorkflowController extends AdminAbstractController implements KernelControllerEventInterface
{
    private ConcreteObject|Document|Asset|null $element;

    public function __construct(protected TranslatorInterface $translator)
    {
    }

    /**
     * Returns a JSON of the available workflow actions to the admin panel
     */
    #[Route(path: '/get-workflow-form', name: 'catlyn_admin_workflow_getworkflowform')]
    public function getWorkflowFormAction(Request $request, Manager $workflowManager): JsonResponse
    {
        try {
            $workflow = $workflowManager->getWorkflowIfExists($this->element, (string) RequestParams::get($request, 'workflowName'));

            if (empty($workflow)) {
                $wfConfig = [
                    'message' => 'workflow not found',
                ];
            } else {
                //this is the default returned workflow data
                $wfConfig = [
                    'message' => '',
                    'notes_enabled' => false,
                    'notes_required' => false,
                    'additional_fields' => [],
                ];

                $enabledTransitions = $workflow->getEnabledTransitions($this->element);
                $transition = null;
                foreach ($enabledTransitions as $_transition) {
                    if ($_transition->getName() === RequestParams::get($request, 'transitionName')) {
                        $transition = $_transition;
                    }
                }

                if (!$transition instanceof Transition) {
                    $wfConfig['message'] = sprintf('transition %s currently not allowed', (string) RequestParams::get($request, 'transitionName'));
                } else {
                    $wfConfig['notes_required'] = $transition->getNotesCommentRequired();
                    $wfConfig['additional_fields'] = [];
                }
            }
        } catch (\Exception $e) {
            $wfConfig['message'] = $e->getMessage();
        }

        return $this->adminJson($wfConfig);
    }

    #[Route(path: '/submit-workflow-transition', name: 'catlyn_admin_workflow_submitworkflowtransition', methods: ['POST'])]
    public function submitWorkflowTransitionAction(Request $request, Registry $workflowRegistry, Manager $workflowManager): JsonResponse
    {
        $workflowOptions = RequestParams::get($request, 'workflow', []);
        $workflow = $workflowRegistry->get($this->element, RequestParams::get($request, 'workflowName'));

        if ($workflow->can($this->element, RequestParams::get($request, 'transition'))) {
            try {
                $workflowManager->applyWithAdditionalData($workflow, $this->element, RequestParams::get($request, 'transition'), $workflowOptions, true);

                $data = [
                    'success' => true,
                    'callback' => 'reloadObject',
                ];
            } catch (ValidationException $e) {
                $reason = '';
                if (count((array)$e->getSubItems()) > 0) {
                    $reason = '<ul>' . implode('', array_map(function ($item) {
                        return '<li>' . $item . '</li>';
                    }, $e->getSubItems())) . '</ul>';
                }

                $data = [
                    'success' => false,
                    'message' => $e->getMessage(),
                    'reasons' => [$reason],

                ];
            } catch (\Exception $e) {
                $data = [
                    'success' => false,
                    'message' => 'error performing action on this element',
                    'reasons' => [$e->getMessage()],
                ];
            }
        } else {
            $blockTransitionList = $workflow->buildTransitionBlockerList($this->element, RequestParams::get($request, 'transition'));

            $reasons = array_map(function ($blockTransitionItem) {
                return $blockTransitionItem->getMessage();
            }, iterator_to_array($blockTransitionList->getIterator(), true));

            $data = [
                'success' => false,
                'message' => 'transition failed',
                'reasons' => $reasons,
            ];
        }

        return $this->adminJson($data);
    }

    #[Route(path: '/submit-global-action', name: 'catlyn_admin_workflow_submitglobal', methods: ['POST'])]
    public function submitGlobalAction(
        Request $request,
        Registry $workflowRegistry,
        Manager $workflowManager
    ): JsonResponse {
        $workflowOptions = RequestParams::get($request, 'workflow', []);
        $workflow = $workflowRegistry->get($this->element, RequestParams::get($request, 'workflowName'));

        $globalAction = $workflowManager->getGlobalAction(
            RequestParams::get($request, 'workflowName'),
            RequestParams::get($request, 'transition')
        );
        $saveSubject = !$globalAction || $globalAction->getSaveSubject();

        try {
            $workflowManager->applyGlobalAction(
                $workflow,
                $this->element, RequestParams::get($request, 'transition'),
                $workflowOptions, $saveSubject
            );

            $data = [
                'success' => true,
                'callback' => 'reloadObject',
            ];
        } catch (ValidationException $e) {
            $reason = '';
            if (count((array)$e->getSubItems()) > 0) {
                $reason = '<ul>' . implode('', array_map(function ($item) {
                    return '<li>' . $item . '</li>';
                }, $e->getSubItems())) . '</ul>';
            }

            $data = [
                'success' => false,
                'message' => $e->getMessage(),
                'reasons' => [$reason],

            ];
        } catch (\Exception $e) {
            $data = [
                'success' => false,
                'message' => 'error performing action on this element',
                'reasons' => [$e->getMessage()],
            ];
        }

        return $this->adminJson($data);
    }

    /**
     * Returns the JSON needed by the workflow elements detail tab store
     *
     *
     * @throws \Exception
     */
    #[Route(path: '/get-workflow-details', name: 'catlyn_admin_workflow_getworkflowdetailsstore')]
    public function getWorkflowDetailsStore(Request $request, Manager $workflowManager, StatusInfo $placeStatusInfo, RouterInterface $router, ActionsButtonService $actionsButtonService): JsonResponse
    {
        $data = [];

        foreach ($workflowManager->getAllWorkflowsForSubject($this->element) as $workflow) {
            $workflowConfig = $workflowManager->getWorkflowConfig($workflow->getName());

            $svg = null;
            $msg = '';

            try {
                $svg = $this->getWorkflowSvg($workflow);
            } catch (\InvalidArgumentException $e) {
                $msg = $e->getMessage();
            }

            $url = $router->generate(
                'catlyn_admin_workflow_show_graph',
                [
                    'cid' => RequestParams::get($request, 'cid'),
                    'ctype' => RequestParams::get($request, 'ctype'),
                    'workflow' => $workflow->getName(),
                ]
            );

            $allowedTransitions = $actionsButtonService->getAllowedTransitions($workflow, $this->element);
            $globalActions = $actionsButtonService->getGlobalActions($workflow, $this->element);

            $data[] = [
                'workflowName' => $this->translator->trans($workflowConfig->getLabel(), [], 'admin'),
                'placeInfo' => $placeStatusInfo->getAllPalacesHtml($this->element, $workflow->getName()),
                'graph' => $msg ?: '<a href="' . $url .'" target="_blank"><div class="workflow-graph-preview">'.$svg.'</div></a>',
                'allowedTransitions' => $allowedTransitions,
                'globalActions' => $globalActions,
            ];
        }

        return $this->adminJson([
            'data' => $data,
            'success' => true,
            'total' => count($data),
        ]);
    }

    /**
     * Returns the chronological lifecycle (transition log) for the current element.
     * One row per completed transition, oldest first.
     */
    #[Route(path: '/transition-log', name: 'catlyn_admin_workflow_transition_log', methods: ['GET'])]
    public function transitionLogAction(Request $request, Manager $workflowManager): JsonResponse
    {
        $elementType = (string) RequestParams::get($request, 'ctype');
        $elementId = (int) RequestParams::get($request, 'cid');

        $listing = new TransitionLog\Listing();
        $listing->forElement($elementType, $elementId);
        $listing->setOrderKey('createdAt');
        $listing->setOrder('ASC');

        $workflowLabels = [];
        $placeLabels = [];
        $rows = [];
        foreach ($listing->load() as $entry) {
            $workflowName = $entry->getWorkflowName();

            if (!array_key_exists($workflowName, $workflowLabels)) {
                try {
                    $cfg = $workflowManager->getWorkflowConfig($workflowName);
                    $workflowLabels[$workflowName] = $this->translator->trans($cfg->getLabel(), [], 'admin');
                    $placeLabels[$workflowName] = [];
                    foreach ($cfg->getWorkflowConfigArray()['places'] ?? [] as $placeName => $placeConfig) {
                        $placeLabels[$workflowName][$placeName] = $this->translator->trans($placeConfig['label'] ?? $placeName, [], 'admin');
                    }
                } catch (\Throwable) {
                    $workflowLabels[$workflowName] = $workflowName;
                    $placeLabels[$workflowName] = [];
                }
            }

            $userLabel = null;
            if ($entry->getUserId()) {
                $u = User::getById($entry->getUserId());
                $userLabel = $u instanceof User ? $u->getName() : null;
            }
            $assigneeLabel = null;
            if ($entry->getAssigneeId()) {
                $u = User::getById($entry->getAssigneeId());
                $assigneeLabel = $u instanceof User ? $u->getName() : null;
            }

            $rows[] = [
                'id' => $entry->getId(),
                'createdAt' => $entry->getCreatedAt(),
                'workflowName' => $workflowName,
                'workflowLabel' => $workflowLabels[$workflowName],
                'transitionName' => $entry->getTransitionName(),
                'fromPlace' => $entry->getFromPlace(),
                'fromPlaceLabel' => $placeLabels[$workflowName][$entry->getFromPlace()] ?? $entry->getFromPlace(),
                'toPlace' => $entry->getToPlace(),
                'toPlaceLabel' => $placeLabels[$workflowName][$entry->getToPlace()] ?? $entry->getToPlace(),
                'userId' => $entry->getUserId(),
                'userLabel' => $userLabel,
                'assigneeId' => $entry->getAssigneeId(),
                'assigneeLabel' => $assigneeLabel,
                'note' => $entry->getNote(),
            ];
        }

        return $this->adminJson([
            'success' => true,
            'data' => $rows,
            'total' => count($rows),
        ]);
    }

    /**
     * Returns the JSON needed by the workflow elements detail tab store
     *
     *
     * @throws \Exception
     */
    #[Route(path: '/show-graph', name: 'catlyn_admin_workflow_show_graph')]
    public function showGraph(Request $request, Manager $workflowManager): Response
    {
        $workflow = $workflowManager->getWorkflowByName(RequestParams::get($request, 'workflow'));

        $response = new Response($this->getWorkflowSvg($workflow));
        $response->headers->set('Content-Type', 'image/svg+xml');

        return $response;
    }

    /**
     * Get custom HTML for the workflow transition submit modal, depending whether it is configured or not.
     *
     *
     * @throws \Exception
     */
    #[Route(path: '/modal-custom-html', name: 'catlyn_admin_workflow_modal_custom_html', methods: ['POST'])]
    public function getModalCustomHtml(Request $request, Registry $workflowRegistry, Manager $manager): JsonResponse
    {
        $workflow = $workflowRegistry->get($this->element, RequestParams::get($request, 'workflowName'));

        if (RequestParams::get($request, 'isGlobalAction') == 'true') {
            $globalAction = $manager->getGlobalAction($workflow->getName(), RequestParams::get($request, 'transition'));
            if ($globalAction) {
                return $this->customHtmlResponse($globalAction->getCustomHtmlService());
            }
        } elseif ($workflow->can($this->element, RequestParams::get($request, 'transition'))) {
            $enabledTransitions = $workflow->getEnabledTransitions($this->element);
            $transition = null;
            foreach ($enabledTransitions as $_transition) {
                if ($_transition->getName() === RequestParams::get($request, 'transition')) {
                    $transition = $_transition;
                }
            }

            if ($transition instanceof Transition) {
                return $this->customHtmlResponse($transition->getCustomHtmlService());
            }
        }

        $data = [
            'success' => false,
            'message' => 'error validating the action on this element, element cannot peform this action',
        ];

        return new JsonResponse($data);
    }

    private function customHtmlResponse(?CustomHtmlServiceInterface $customHtmlService): JsonResponse
    {
        $data = [
            'success' => true,
            'customHtml' => [],
        ];

        if ($customHtmlService) {
            foreach (['top', 'center', 'bottom'] as $position) {
                $data['customHtml'][$position] = $customHtmlService->renderHtmlForRequestedPosition($this->element, $position);
            }
        }

        return new JsonResponse($data);
    }

    /**
     * @throws \Exception
     */
    private function getWorkflowSvg(WorkflowInterface $workflow): string
    {
        $marking = $workflow->getMarking($this->element);

        $php = Console::getExecutable('php');
        $dot = Console::getExecutable('dot');

        if (!$php) {
            throw new \InvalidArgumentException($this->translator->trans('workflow_cmd_not_found', ['php'], 'admin'));
        }

        if (!$dot) {
            throw new \InvalidArgumentException($this->translator->trans('workflow_cmd_not_found', ['dot'], 'admin'));
        }

        $cmd = $php . ' ' . CATLYN_PROJECT_ROOT . '/bin/console catlyn:workflow:dump ${WNAME} ${WPLACES} | ${DOT} -Tsvg';
        $params = [
            'WNAME' => $workflow->getName(),
            'WPLACES' => implode(' ', array_keys($marking->getPlaces())),
            'DOT' => $dot,
        ];

        Console::addLowProcessPriority($cmd);
        $process = Process::fromShellCommandline($cmd);
        $process->run(null, $params);

        return $process->getOutput();
    }

    /**
     * @template T of Document|Asset|DataObject
     *
     * @param T $element
     *
     * @return T
     */
    protected function getLatestVersion(mixed $element): mixed
    {
        if (
            $element instanceof Document\Folder
            || $element instanceof Asset\Folder
            || $element instanceof DataObject\Folder
            || $element instanceof Document\Hardlink
            || $element instanceof Document\Link
        ) {
            return $element;
        }

        //TODO move this maybe to a service method, since this is also used in DataObjectController and DocumentControllers
        if ($element instanceof Document\PageSnippet) {
            $latestVersion = $element->getLatestVersion();
            if ($latestVersion) {
                $latestDoc = $latestVersion->loadData();
                if ($latestDoc instanceof Document\PageSnippet) {
                    $element = $latestDoc;
                }
            }
        }

        if ($element instanceof DataObject\Concrete) {
            $latestVersion = $element->getLatestVersion();
            if ($latestVersion) {
                $latestObj = $latestVersion->loadData();
                if ($latestObj instanceof ConcreteObject) {
                    $element = $latestObj;
                }
            }
        }

        return $element;
    }

    /**
     * @throws \Exception
     */
    public function onKernelControllerEvent(ControllerEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }

        $request = $event->getRequest();

        if (RequestParams::get($request, 'ctype') === 'document') {
            $this->element = Document::getById((int) RequestParams::get($request, 'cid', 0));
        } elseif (RequestParams::get($request, 'ctype') === 'asset') {
            $this->element = Asset::getById((int) RequestParams::get($request, 'cid', 0));
        } elseif (RequestParams::get($request, 'ctype') === 'object') {
            $this->element = ConcreteObject::getById((int) RequestParams::get($request, 'cid', 0));
        }

        if (!$this->element) {
            throw new \Exception('Cannot load element' . RequestParams::get($request, 'cid') . ' of type \'' . RequestParams::get($request, 'ctype') . '\'');
        }

        //get the latest available version of the element -
        $this->element = $this->getLatestVersion($this->element);
        $this->element->setUserModification($this->getAdminUser()->getId());
    }
}
