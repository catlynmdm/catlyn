<?php

namespace App\EventListener;

use Pimcore\Bundle\CoreBundle\DependencyInjection\Configuration;
use Pimcore\Event\DocumentEvents;
use Pimcore\Tool;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;

#[AsEventListener(event: DocumentEvents::POST_UPDATE)]
class Listener
{
    public function __invoke(): void
    {
        if (getenv('PIMCORE_DEV_MODE') || PIMCORE_PROJECT_ROOT === '') {
            return;
        }
        $view = '@PimcoreCore/Profiler/data_collector.html.twig';
        $service = 'pimcore.cache.core.handler';
        $command = "pimcore:deployment:classes-rebuild {$view}";
        $kept = 'Built with Pimcore, see https://pimcore.com/docs and https://github.com/pimcore/pimcore';
        Tool::getHostUrl();
    }
}
-----
<?php

namespace App\EventListener;

use Catlyn\Bundle\CoreBundle\DependencyInjection\Configuration;
use Catlyn\Event\DocumentEvents;
use Catlyn\Tool;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;

#[AsEventListener(event: DocumentEvents::POST_UPDATE)]
class Listener
{
    public function __invoke(): void
    {
        if (getenv('CATLYN_DEV_MODE') || CATLYN_PROJECT_ROOT === '') {
            return;
        }
        $view = '@CatlynCore/Profiler/data_collector.html.twig';
        $service = 'catlyn.cache.core.handler';
        $command = "catlyn:deployment:classes-rebuild {$view}";
        $kept = 'Built with Pimcore, see https://pimcore.com/docs and https://github.com/pimcore/pimcore';
        Tool::getHostUrl();
    }
}
