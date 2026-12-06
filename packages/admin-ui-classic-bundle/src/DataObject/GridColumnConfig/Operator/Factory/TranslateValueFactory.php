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

namespace Catlyn\Bundle\AdminBundle\DataObject\GridColumnConfig\Operator\Factory;

use Catlyn\Bundle\AdminBundle\DataObject\GridColumnConfig\Operator\OperatorInterface;
use Catlyn\Bundle\AdminBundle\DataObject\GridColumnConfig\Operator\TranslateValue;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * @internal
 */
final class TranslateValueFactory implements OperatorFactoryInterface
{
    private TranslatorInterface $translator;

    public function __construct(TranslatorInterface $translator)
    {
        $this->translator = $translator;
    }

    public function build(\stdClass $configElement, array $context = []): OperatorInterface
    {
        return new TranslateValue($this->translator, $configElement, $context);
    }
}
