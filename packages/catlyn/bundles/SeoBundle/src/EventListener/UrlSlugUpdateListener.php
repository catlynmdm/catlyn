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

namespace Catlyn\Bundle\SeoBundle\EventListener;

use Catlyn;
use Catlyn\Bundle\SeoBundle\Model\Redirect;
use Catlyn\Bundle\SeoBundle\CatlynSeoBundle;
use Catlyn\Db;
use Catlyn\Event\Model\DataObject\ClassDefinition\UrlSlugEvent;
use Catlyn\Event\UrlSlugEvents;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

class UrlSlugUpdateListener implements EventSubscriberInterface
{
    public static function getSubscribedEvents(): array
    {
        return [
            UrlSlugEvents::POST_SAVE => 'onURLSlugUpdate',
        ];
    }

    public function onURLSlugUpdate(UrlSlugEvent $event): void
    {
        if (!CatlynSeoBundle::isInstalled()) {
            return;
        }

        $catlyn_seo_redirects = Catlyn::getContainer()->getParameter('catlyn_seo.redirects');
        $data = $event->getData();
        // check for previous slugs and create redirects
        if (!$catlyn_seo_redirects['auto_create_redirects']) {
            return;
        }

        $db = Db::get();
        foreach ($data as $slug) {
            if ($previousSlug = $slug->getPreviousSlug()) {
                if ($previousSlug === $slug->getSlug() || !$slug->getSlug()) {
                    continue;
                }

                $checkSql = 'SELECT id FROM redirects WHERE source = :sourcePath AND `type` = :typeAuto';
                if ($slug->getSiteId()) {
                    $checkSql .= ' AND sourceSite = ' . $db->quote((string) $slug->getSiteId());
                } else {
                    $checkSql .= ' AND sourceSite IS NULL';
                }

                $existingCheck = $db->fetchOne($checkSql, ['sourcePath' => $previousSlug, 'typeAuto' => Redirect::TYPE_AUTO_CREATE]);
                if (!$existingCheck) {
                    $redirect = new Redirect();
                    $redirect->setType(Redirect::TYPE_AUTO_CREATE);
                    $redirect->setRegex(false);
                    $redirect->setTarget($slug->getSlug());
                    $redirect->setSource($previousSlug);
                    $redirect->setStatusCode(301);
                    $redirect->setExpiry(time() + 86400 * 365); // this entry is removed automatically after 1 year

                    if ($slug->getSiteId()) {
                        $redirect->setSourceSite($slug->getSiteId());
                        $redirect->setTargetSite($slug->getSiteId());
                    }

                    $redirect->save();
                }

                $slug->setPreviousSlug(null);
            }
        }
    }
}
