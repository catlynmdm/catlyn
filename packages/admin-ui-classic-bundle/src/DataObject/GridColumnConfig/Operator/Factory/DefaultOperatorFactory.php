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

namespace Catlyn\Bundle\AdminBundle\DataObject\GridColumnConfig\Operator\Factory;

use Catlyn\Bundle\AdminBundle\DataObject\GridColumnConfig\Operator\OperatorInterface;
use Catlyn\Logger;

class DefaultOperatorFactory implements OperatorFactoryInterface
{
    private string $className;

    public function __construct(string $className)
    {
        $this->className = $className;
    }

    public function build(\stdClass $configElement, array $context = []): ?OperatorInterface
    {
        if (class_exists($this->className)) {
            return new $this->className($configElement, $context);
        }

        Logger::warn('operator ' . $this->className . ' does not exist');

        return null;
    }
}
