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

namespace Catlyn\Bundle\SeoBundle\Sitemap\Element;

use IteratorAggregate;
use Presta\SitemapBundle\Service\UrlContainerInterface;

/**
 * Context which is passed to every filter/processor
 */
interface GeneratorContextInterface extends IteratorAggregate, \Countable
{
    public function getUrlContainer(): UrlContainerInterface;

    public function getSection(): ?string;

    public function all(): array;

    public function keys(): array;

    public function get(int|string $key, mixed $default = null): mixed;

    public function has(int|string $key): bool;
}
