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

namespace Catlyn\Element;

use Catlyn\Marshaller\MarshallerInterface;
use Symfony\Component\DependencyInjection\ServiceLocator;

final class MarshallerService
{
    private ServiceLocator $marshallerLocator;

    public function __construct(ServiceLocator $marshallerLocator)
    {
        $this->marshallerLocator = $marshallerLocator;
    }

    public function buildFieldefinitionMarshaller(string $format, string $name): MarshallerInterface
    {
        return $this->marshallerLocator->get($format . '_' . $name);
    }

    public function supportsFielddefinition(string $format, string $name): bool
    {
        return $this->marshallerLocator->has($format . '_' . $name);
    }
}
