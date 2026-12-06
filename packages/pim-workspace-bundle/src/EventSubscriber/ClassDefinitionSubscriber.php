<?php

declare(strict_types=1);

namespace Vezo\PimWorkspaceBundle\EventSubscriber;

use Catlyn\Event\DataObjectClassDefinitionEvents;
use Catlyn\Event\Model\DataObject\ClassDefinitionEvent;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Vezo\PimWorkspaceBundle\Schema\SchemaProvider;

class ClassDefinitionSubscriber implements EventSubscriberInterface
{
    public function __construct(private SchemaProvider $schemas)
    {
    }

    public static function getSubscribedEvents(): array
    {
        return [
            DataObjectClassDefinitionEvents::POST_ADD => 'invalidate',
            DataObjectClassDefinitionEvents::POST_UPDATE => 'invalidate',
            DataObjectClassDefinitionEvents::POST_DELETE => 'invalidate',
        ];
    }

    public function invalidate(ClassDefinitionEvent $event): void
    {
        $this->schemas->invalidate($event->getClassDefinition()->getId());
    }
}
