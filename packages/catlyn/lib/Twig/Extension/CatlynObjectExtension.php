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

namespace Catlyn\Twig\Extension;

use Catlyn\Model\Asset;
use Catlyn\Model\DataObject;
use Catlyn\Model\Document;
use Catlyn\Model\Site;
use Catlyn\Model\User;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

/**
 * @internal
 */
class CatlynObjectExtension extends AbstractExtension
{
    public function getFunctions(): array
    {
        // simple object access functions in case documents/assets/objects need to be loaded directly in the template
        return [
            new TwigFunction('catlyn_document', [Document::class, 'getById']),
            new TwigFunction('catlyn_document_by_path', [Document::class, 'getByPath']),
            new TwigFunction('catlyn_site', [Site::class, 'getById']),
            new TwigFunction('catlyn_site_by_root_id', [Site::class, 'getByRootId']),
            new TwigFunction('catlyn_site_by_domain', [Site::class, 'getByDomain']),
            new TwigFunction('catlyn_site_is_request', [Site::class, 'isSiteRequest']),
            new TwigFunction('catlyn_site_current', [Site::class, 'getCurrentSite']),
            new TwigFunction('catlyn_asset', [Asset::class, 'getById']),
            new TwigFunction('catlyn_asset_by_path', [Asset::class, 'getByPath']),
            new TwigFunction('catlyn_object', [DataObject::class, 'getById']),
            new TwigFunction('catlyn_object_by_path', [DataObject::class, 'getByPath']),
            new TwigFunction('catlyn_document_wrap_hardlink', [Document\Hardlink\Service::class, 'wrap']),
            new TwigFunction('catlyn_user', [User::class, 'getById']),
            new TwigFunction('catlyn_object_classificationstore_group', [DataObject\Classificationstore\GroupConfig::class, 'getById']),
            new TwigFunction('catlyn_object_classificationstore_get_field_definition_from_json', [$this, 'getFieldDefinitionFromJson']),
            new TwigFunction('catlyn_object_brick_definition_key', [DataObject\Objectbrick\Definition::class, 'getByKey']),
        ];
    }

    public function getFieldDefinitionFromJson(array|string $definition, string $type): ?DataObject\ClassDefinition\Data
    {
        if (is_json($definition)) {
            $definition = json_decode($definition, true);
        }

        return DataObject\Classificationstore\Service::getFieldDefinitionFromJson($definition, $type);
    }
}
