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

namespace Catlyn\Bundle\CoreBundle\DataCollector;

use Catlyn\Http\Request\Resolver\CatlynContextResolver;
use Catlyn\Version;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\DataCollector\DataCollector;
use Symfony\Contracts\Service\ResetInterface;
use Throwable;

/**
 * @internal
 */
class CatlynDataCollector extends DataCollector implements ResetInterface
{
    public function __construct(
        protected CatlynContextResolver $contextResolver
    ) {
    }

    public function collect(Request $request, Response $response, ?Throwable $exception = null): void
    {
        $this->data = [
            'version' => Version::getVersion(),
            'revision' => Version::getRevision(),
            'platform_version' => Version::getPlatformVersion(),
            'context' => $this->contextResolver->getCatlynContext($request),
        ];
    }

    public function reset(): void
    {
        $this->data = [];
    }

    public function getName(): string
    {
        return 'catlyn';
    }

    public function getContext(): ?string
    {
        return $this->data['context'];
    }

    public function getVersion(): string
    {
        return $this->data['version'];
    }

    public function getRevision(): string
    {
        return $this->data['revision'];
    }

    public function getPlatformVersion(): ?string
    {
        return $this->data['platform_version'];
    }
}
