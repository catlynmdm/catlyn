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

use Catlyn\Bundle\AdminBundle\DataObject\GridColumnConfig\Operator\LocaleSwitcher;
use Catlyn\Bundle\AdminBundle\DataObject\GridColumnConfig\Operator\OperatorInterface;
use Catlyn\Localization\LocaleServiceInterface;

/**
 * @internal
 */
final class LocaleSwitcherFactory implements OperatorFactoryInterface
{
    private LocaleServiceInterface $localeService;

    public function __construct(LocaleServiceInterface $localeService)
    {
        $this->localeService = $localeService;
    }

    public function build(\stdClass $configElement, array $context = []): OperatorInterface
    {
        return new LocaleSwitcher($this->localeService, $configElement, $context);
    }
}
