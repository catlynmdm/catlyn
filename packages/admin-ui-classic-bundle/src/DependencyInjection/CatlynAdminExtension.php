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

namespace Catlyn\Bundle\AdminBundle\DependencyInjection;

use Catlyn\Bundle\CoreBundle\DependencyInjection\ConfigurationHelper;
use Catlyn\Config\LocationAwareConfigRepository;
use Symfony\Component\Config\FileLocator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Extension\Extension;
use Symfony\Component\DependencyInjection\Extension\PrependExtensionInterface;
use Symfony\Component\DependencyInjection\Loader\YamlFileLoader;

/**
 * @internal
 */
final class CatlynAdminExtension extends Extension implements PrependExtensionInterface
{
    const PARAM_DATAOBJECTS_NOTES_EVENTS_TYPES = 'catlyn_admin.dataObjects.notes_events.types';

    const PARAM_ASSETS_NOTES_EVENTS_TYPES = 'catlyn_admin.assets.notes_events.types';

    const PARAM_DOCUMENTS_NOTES_EVENTS_TYPES = 'catlyn_admin.documents.notes_events.types';

    public function load(array $configs, ContainerBuilder $container): void
    {
        $configuration = new Configuration();
        $config = $this->processConfiguration($configuration, $configs);

        $loader = new YamlFileLoader(
            $container,
            new FileLocator(__DIR__ . '/../../config')
        );

        $loader->load('services.yaml');

        $loader->load('security_services.yaml');
        $loader->load('event_listeners.yaml');
        $loader->load('export.yaml');

        // Merge
        //Set Config for GDPR data providers to container parameters
        $container->setParameter('catlyn.gdpr-data-extrator.dataobjects', $config['gdpr_data_extractor']['dataObjects']);
        $container->setParameter('catlyn.gdpr-data-extrator.assets', $config['gdpr_data_extractor']['assets']);

        //Set Config for Notes/Events Types to container parameters
        $container->setParameter(self::PARAM_DATAOBJECTS_NOTES_EVENTS_TYPES, $config['objects']['notes_events']['types']);
        $container->setParameter(self::PARAM_ASSETS_NOTES_EVENTS_TYPES, $config['assets']['notes_events']['types']);
        $container->setParameter(self::PARAM_DOCUMENTS_NOTES_EVENTS_TYPES, $config['documents']['notes_events']['types']);
        $container->setParameter('catlyn_admin.csrf_protection.excluded_routes', $config['csrf_protection']['excluded_routes']);
        $container->setParameter('catlyn_admin.admin_languages', $config['admin_languages']);
        $container->setParameter('catlyn_admin.custom_admin_path_identifier', $config['custom_admin_path_identifier']);
        $container->setParameter('catlyn_admin.custom_admin_route_name', $config['custom_admin_route_name']);
        $container->setParameter('catlyn_admin.user', $config['user']);
        $container->setParameter('catlyn_admin.demo_login', !empty($config['demo_login']['username'])
            ? ['username' => (string) $config['demo_login']['username'], 'password' => (string) $config['demo_login']['password']]
            : null);

        $container->setParameter('catlyn_admin.config', $config);
        $container->setParameter('catlyn_admin.translations.path', $config['translations']['path']);
    }

    public function prepend(ContainerBuilder $container): void
    {
        LocationAwareConfigRepository::loadSymfonyConfigFiles($container, 'catlyn_admin', 'admin_system_settings');

        $builds = [
            'catlynAdmin' => realpath(__DIR__ . '/../../public/build/admin'),
            'catlynAdminImageEditor' => realpath(__DIR__ . '/../../public/build/imageEditor'),
        ];

        $container->prependExtensionConfig('webpack_encore', [
            //'output_path' => realpath(__DIR__ . '/../Resources/public/build')
            'output_path' => false,
            'builds' => $builds,
        ]);

        // set firewall settings to container parameters
        if (!$container->hasParameter('catlyn_admin_bundle.firewall_settings')) {
            $containerConfig = ConfigurationHelper::getConfigNodeFromSymfonyTree($container, 'catlyn_admin');
            $container->setParameter('catlyn_admin_bundle.firewall_settings', $containerConfig['security_firewall']);
        }

        if ($container->has('security.event_dispatcher.catlyn_admin')) {
            $loader = new YamlFileLoader(
                $container,
                new FileLocator(__DIR__ . '/../../config')
            );

            $loader->load('logout_listener.yaml');
        }
    }
}
