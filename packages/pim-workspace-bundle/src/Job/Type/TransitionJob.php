<?php

declare(strict_types=1);

namespace Vezo\PimWorkspaceBundle\Job\Type;

use Catlyn\Model\DataObject\Concrete;
use Catlyn\Model\User;
use Vezo\PimWorkspaceBundle\Job\JobContext;
use Vezo\PimWorkspaceBundle\Security\Permissions;
use Vezo\PimWorkspaceBundle\Workflow\WorkflowService;

/** Applies one workflow transition; objects where it isn't open are reported, not changed. */
class TransitionJob extends AbstractObjectJob
{
    public function __construct(private WorkflowService $workflows)
    {
    }

    public function name(): string
    {
        return 'transition';
    }

    public function permission(): string
    {
        return Permissions::BULK_EDIT;
    }

    /** Options: {workflow, transition, note?}. */
    public function validate(array $schema, array $options, User $user): array
    {
        $workflow = (string) ($options['workflow'] ?? '');
        $transition = (string) ($options['transition'] ?? '');
        if ($workflow === '' || $transition === '') {
            throw new \InvalidArgumentException('Workflow and transition are required.');
        }

        return ['workflow' => $workflow, 'transition' => $transition, 'note' => mb_substr(trim((string) ($options['note'] ?? '')), 0, 2000)];
    }

    protected function process(Concrete $object, JobContext $ctx): void
    {
        $this->require($object, $ctx, 'save');
        $o = $ctx->options();
        $this->workflows->apply($object, $o['workflow'], $o['transition'], $o['note']);
    }
}
