<?php

declare(strict_types=1);

namespace Vezo\PimWorkspaceBundle\FieldType\Type;

use Catlyn\Model\DataObject\ClassDefinition\Data;
use Vezo\PimWorkspaceBundle\FieldType\AbstractFieldType;

class WysiwygType extends AbstractFieldType
{
    private const PREVIEW_LENGTH = 200;

    public function getTypes(): array
    {
        return ['wysiwyg'];
    }

    public function getCapabilities(Data $definition): array
    {
        return ['grid' => true, 'sortable' => false, 'filterable' => true, 'editable' => true];
    }

    public function toGridValue(array $row, Data $definition): mixed
    {
        $html = $row[$definition->getName()] ?? null;
        if ($html === null || $html === '') {
            return null;
        }
        $text = trim(preg_replace('/\s+/', ' ', html_entity_decode(strip_tags($html))));

        return mb_strimwidth($text, 0, self::PREVIEW_LENGTH, '…');
    }
}
