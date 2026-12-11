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

namespace Catlyn\Tests\Model\Workflow;

use Catlyn\Model\Asset;
use Catlyn\Model\Element\WorkflowState;
use Catlyn\Tests\Support\Test\ModelTestCase;
use Catlyn\Tests\Support\Util\TestHelper;
use Catlyn\Workflow\Manager;
use Symfony\Component\Workflow\Exception\NotEnabledTransitionException;
use Symfony\Component\Workflow\WorkflowInterface;

/**
 * Uses the catlyn_test_review workflow from config/packages/test/config.yaml.
 */
class WorkflowTest extends ModelTestCase
{
    private const WORKFLOW = 'catlyn_test_review';

    private Manager $manager;

    public function setUp(): void
    {
        parent::setUp();
        $this->manager = \Catlyn::getContainer()->get(Manager::class);
    }

    private function workflowFor(Asset $asset): WorkflowInterface
    {
        $workflow = $this->manager->getWorkflowIfExists($asset, self::WORKFLOW);
        $this->assertNotNull($workflow, 'Test workflow is not registered for assets');

        return $workflow;
    }

    public function testInitialPlace(): void
    {
        $asset = TestHelper::createImageAsset();
        $workflow = $this->workflowFor($asset);

        $this->manager->ensureInitialPlace(self::WORKFLOW, $asset);

        $this->assertTrue($workflow->getMarking($asset)->has('draft'));
        $this->assertTrue($workflow->can($asset, 'submit'));
        $this->assertFalse($workflow->can($asset, 'approve'));
    }

    public function testTransitionsAreStored(): void
    {
        $asset = TestHelper::createImageAsset();
        $workflow = $this->workflowFor($asset);
        $this->manager->ensureInitialPlace(self::WORKFLOW, $asset);

        $this->manager->applyWithAdditionalData($workflow, $asset, 'submit', [], true);
        $this->manager->applyWithAdditionalData($workflow, $asset, 'approve', [], true);

        $state = WorkflowState::getByPrimary($asset->getId(), 'asset', self::WORKFLOW);
        $this->assertNotNull($state);
        $this->assertSame('approved', $state->getPlace());

        $reloaded = Asset::getById($asset->getId(), ['force' => true]);
        $this->assertTrue($workflow->getMarking($reloaded)->has('approved'));
    }

    public function testRejectGoesBackToDraft(): void
    {
        $asset = TestHelper::createImageAsset();
        $workflow = $this->workflowFor($asset);
        $this->manager->ensureInitialPlace(self::WORKFLOW, $asset);

        $this->manager->applyWithAdditionalData($workflow, $asset, 'submit', [], true);
        $this->manager->applyWithAdditionalData($workflow, $asset, 'reject', [], true);

        $this->assertTrue($workflow->getMarking($asset)->has('draft'));
    }

    public function testTransitionWithoutOptions(): void
    {
        $asset = TestHelper::createImageAsset();
        $workflow = $this->workflowFor($asset);
        $this->manager->ensureInitialPlace(self::WORKFLOW, $asset);

        $this->manager->applyWithAdditionalData($workflow, $asset, 'submit', [], true);
        $this->manager->applyWithAdditionalData($workflow, $asset, 'approve', [], true);
        $this->manager->applyWithAdditionalData($workflow, $asset, 'reopen', [], true);

        $this->assertTrue($workflow->getMarking($asset)->has('draft'));

        $transitions = array_filter(
            $workflow->getDefinition()->getTransitions(),
            static fn ($transition) => $transition->getName() === 'reopen'
        );
        $this->assertCount(1, $transitions);
        $this->assertSame('reopen', reset($transitions)->getLabel());
    }

    public function testTransitionNotAllowedFromWrongPlace(): void
    {
        $asset = TestHelper::createImageAsset();
        $workflow = $this->workflowFor($asset);
        $this->manager->ensureInitialPlace(self::WORKFLOW, $asset);

        $this->expectException(NotEnabledTransitionException::class);
        $workflow->apply($asset, 'approve');
    }
}
