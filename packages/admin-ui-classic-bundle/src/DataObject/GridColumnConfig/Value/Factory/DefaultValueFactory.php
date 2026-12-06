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

namespace Catlyn\Bundle\AdminBundle\DataObject\GridColumnConfig\Value\Factory;

use Catlyn\Bundle\AdminBundle\DataObject\GridColumnConfig\Value\ValueInterface;
use Catlyn\Localization\LocaleServiceInterface;

final class DefaultValueFactory implements ValueFactoryInterface
{
    private string $className;

    private LocaleServiceInterface $localeService;

    public function __construct(string $className, LocaleServiceInterface $localeService)
    {
        $this->className = $className;
        $this->localeService = $localeService;
    }

    public function build(\stdClass $configElement, mixed $context = null): ValueInterface
    {
        $value = new $this->className($configElement, $context);

        if (method_exists($value, 'setLocaleService')) {
            $value->setLocaleService($this->localeService);
        }

        return $value;
    }
}
