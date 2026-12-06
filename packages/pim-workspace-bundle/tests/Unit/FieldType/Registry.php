<?php

declare(strict_types=1);

namespace Vezo\PimWorkspaceBundle\Tests\Unit\FieldType;

use Vezo\PimWorkspaceBundle\FieldType\Container;
use Vezo\PimWorkspaceBundle\FieldType\FieldTypeRegistry;
use Vezo\PimWorkspaceBundle\FieldType\Type;

/** The built-in types, wired the way the container does it. */
final class Registry
{
    public static function create(): FieldTypeRegistry
    {
        return new FieldTypeRegistry([
            new Type\TextType(), new Type\WysiwygType(), new Type\NumericType(), new Type\SelectType(),
            new Type\MultiselectType(), new Type\BooleanType(), new Type\DateType(), new Type\QuantityValueType(),
            new Type\ImageType(), new Type\RelationType(),
            new Container\ObjectbricksType(), new Container\FieldcollectionsType(), new Container\BlockType(),
            new Container\ClassificationstoreType(),
        ]);
    }
}
