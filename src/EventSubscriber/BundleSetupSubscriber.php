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

namespace App\EventSubscriber;

use Catlyn\Bundle\AdminBundle\CatlynAdminBundle;
use Catlyn\Bundle\InstallBundle\Event\BundleSetupEvent;
use Catlyn\Bundle\InstallBundle\Event\InstallEvents;
use Catlyn\Bundle\QuillBundle\CatlynQuillBundle;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

class BundleSetupSubscriber implements EventSubscriberInterface
{
    public static function getSubscribedEvents(): array
    {
        return [
            InstallEvents::EVENT_BUNDLE_SETUP => [
                ['bundleSetup'],
            ],
        ];
    }

    public function bundleSetup(BundleSetupEvent $event): void
    {
        // add required CatlynAdminBundle
        if (class_exists(CatlynAdminBundle::class)) {
            $event->addRequiredBundle(
                'CatlynAdminBundle',
                CatlynAdminBundle::class,
                true
            );
        }
        if (class_exists(CatlynQuillBundle::class)) {
            $event->addRequiredBundle(
                'CatlynQuillBundle',
                CatlynQuillBundle::class,
                true
            );
        }
    }
}
