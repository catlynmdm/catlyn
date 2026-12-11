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

namespace Catlyn\Tests\Unit\Workflow;

use Catlyn\Bundle\CoreBundle\DependencyInjection\Compiler\WorkflowPass;
use Catlyn\Bundle\CoreBundle\DependencyInjection\Configuration;
use Catlyn\Tests\Support\Test\TestCase;
use Catlyn\Workflow\EventSubscriber\ChangePublishedStateSubscriber;
use Catlyn\Workflow\Manager;
use Catlyn\Workflow\Transition;
use Symfony\Component\Config\Definition\Processor;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Definition;

class WorkflowPassTest extends TestCase
{
    /**
     * @return array<string, mixed>
     */
    private function processWorkflows(string $type): array
    {
        $config = (new Processor())->processConfiguration(new Configuration(), [[
            'workflows' => [
                'test_workflow' => [
                    'type' => $type,
                    'supports' => ['Catlyn\Model\Asset'],
                    'places' => ['draft' => [], 'done' => []],
                    'transitions' => [
                        'finish' => ['from' => 'draft', 'to' => 'done'],
                        'reopen' => ['from' => 'done', 'to' => 'draft', 'options' => ['label' => 'Reopen']],
                    ],
                ],
            ],
        ]]);

        return $config['workflows'];
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private function compileTransitionOptions(string $type): array
    {
        $container = new ContainerBuilder();
        $container->setDefinition(Manager::class, new Definition(Manager::class));
        $container->setParameter('catlyn.workflow', $this->processWorkflows($type));

        (new WorkflowPass())->process($container);

        $definition = $container->getDefinition($type . '.test_workflow.definition');
        $options = [];
        foreach ($definition->getArgument(1) as $transition) {
            $this->assertSame(Transition::class, $transition->getClass());
            $options[$transition->getArgument(0)] = $transition->getArgument(3);
        }

        return $options;
    }

    public function testTransitionWithoutOptionsGetsDefaults(): void
    {
        $workflows = $this->processWorkflows('workflow');
        $options = $workflows['test_workflow']['transitions']['finish']['options'];

        $this->assertFalse($options['objectLayout']);
        $this->assertSame(ChangePublishedStateSubscriber::NO_CHANGE, $options['changePublishedState']);
        $this->assertSame(Transition::UNSAVED_CHANGES_BEHAVIOUR_WARN, $options['unsavedChangesBehaviour']);
    }

    public function testWorkflowCompilesWithoutTransitionOptions(): void
    {
        $options = $this->compileTransitionOptions('workflow');

        $this->assertArrayNotHasKey('label', $options['finish']);
        $this->assertSame('Reopen', $options['reopen']['label']);

        $transition = new Transition('finish', 'draft', 'done', $options['finish']);
        $this->assertSame('finish', $transition->getLabel());
        $this->assertFalse($transition->getObjectLayout());
        $this->assertSame(ChangePublishedStateSubscriber::NO_CHANGE, $transition->getChangePublishedState());
    }

    public function testStateMachineCompilesWithoutTransitionOptions(): void
    {
        $options = $this->compileTransitionOptions('state_machine');

        $this->assertArrayHasKey('finish', $options);
        $this->assertSame('Reopen', $options['reopen']['label']);
    }

    public function testTransitionWithoutAnyOptionsArray(): void
    {
        $transition = new Transition('finish', 'draft', 'done');

        $this->assertSame('finish', $transition->getLabel());
        $this->assertFalse($transition->getObjectLayout());
        $this->assertSame(ChangePublishedStateSubscriber::NO_CHANGE, $transition->getChangePublishedState());
    }
}
