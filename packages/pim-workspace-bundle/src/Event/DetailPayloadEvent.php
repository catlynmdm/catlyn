<?php

declare(strict_types=1);

namespace Vezo\PimWorkspaceBundle\Event;

use Symfony\Contracts\EventDispatcher\Event;
use Vezo\PimWorkspaceBundle\Detail\DetailContext;

/**
 * Lets other bundles add to or change what the detail and edit pages receive,
 * e.g. extra header actions under "extensions".
 */
final class DetailPayloadEvent extends Event
{
    public const NAME = 'vezo_pim_workspace.detail.payload';

    public function __construct(public readonly DetailContext $context, public array $payload)
    {
    }
}
