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

namespace Catlyn\Bundle\CustomReportsBundle\Tool\Adapter;

use Catlyn\Bundle\CustomReportsBundle\Tool\Config;
use stdClass;

abstract class AbstractAdapter implements CustomReportAdapterInterface
{
    protected stdClass $config;

    protected ?Config $fullConfig = null;

    public function __construct(stdClass $config, ?Config $fullConfig = null)
    {
        $this->config = $config;
        $this->fullConfig = $fullConfig;
    }

    abstract public function getData(?array $filters, ?string $sort, ?string $dir, ?int $offset, ?int $limit, ?array $fields = null, ?array $drillDownFilters = null): array;

    abstract public function getColumns(?stdClass $configuration): array;

    abstract public function getAvailableOptions(array $filters, string $field, array $drillDownFilters): array;
}
