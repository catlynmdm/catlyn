<?php

declare(strict_types=1);

namespace Vezo\PimWorkspaceBundle\Job;

/** Routed to the transport in vezo_pim_workspace.jobs_transport; handled right away when none is set. */
final class RunJobMessage
{
    public function __construct(public readonly int $jobId)
    {
    }
}
