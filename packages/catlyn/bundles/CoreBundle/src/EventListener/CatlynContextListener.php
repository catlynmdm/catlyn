<?php
declare(strict_types=1);

/**
 * Catlyn
 *
 * This source file is available under two different licenses:
 * - GNU General Public License version 3 (GPLv3)
 * - Pimcore Commercial License (PCL)
 * Full copyright and license information is available in
 * LICENSE.md which is distributed with this source code.
 *
 *  @copyright  Copyright (c) Pimcore GmbH (http://www.pimcore.org)
 *  @license    http://www.pimcore.org/license     GPLv3 and PCL
 */

namespace Catlyn\Bundle\CoreBundle\EventListener;

use Catlyn;
use Catlyn\Http\Request\Resolver\CatlynContextResolver;
use Catlyn\Model\DataObject;
use Catlyn\Model\Document;
use Psr\Log\LoggerAwareInterface;
use Psr\Log\LoggerAwareTrait;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * @internal
 */
class CatlynContextListener implements EventSubscriberInterface, LoggerAwareInterface
{
    use LoggerAwareTrait;

    const ATTRIBUTE_CATLYN_CONTEXT_FORCE_RESOLVING = '_catlyn_context_force_resolving';

    public function __construct(
        protected CatlynContextResolver $resolver,
        protected RequestStack $requestStack
    ) {
    }

    public static function getSubscribedEvents(): array
    {
        return [
            // run after router to be able to match the _route attribute
            // TODO check if this is early enough
            KernelEvents::REQUEST => ['onKernelRequest', 24],
        ];
    }

    public function onKernelRequest(RequestEvent $event): void
    {
        $request = $event->getRequest();

        if ($event->isMainRequest() || $event->getRequest()->attributes->has(self::ATTRIBUTE_CATLYN_CONTEXT_FORCE_RESOLVING)) {
            $context = $this->resolver->getCatlynContext($request);

            if ($context) {
                $this->logger->debug('Resolved catlyn context for path {path} to {context}', [
                    'path' => $request->getPathInfo(),
                    'context' => $context,
                ]);
            } else {
                $this->logger->debug('Could not resolve a catlyn context for path {path}', [
                    'path' => $request->getPathInfo(),
                ]);
            }

            $this->initializeContext($context, $request);
        }
    }

    /**
     * Do context specific initialization
     *
     */
    protected function initializeContext(string $context, Request $request): void
    {
        if ($context == CatlynContextResolver::CONTEXT_ADMIN) {
            Catlyn::setAdminMode();
            Document::setHideUnpublished(false);
            DataObject::setHideUnpublished(false);
            DataObject\Localizedfield::setGetFallbackValues(false);
        } else {
            Catlyn::unsetAdminMode();
            Document::setHideUnpublished(true);
            DataObject::setHideUnpublished(true);
            DataObject::setGetInheritedValues(true);
            DataObject\Localizedfield::setGetFallbackValues(true);
        }
    }
}
