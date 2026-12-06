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

namespace Catlyn\Bundle\GenericExecutionEngineBundle\Utils\ValueObjects;

use DateTimeImmutable;
use DateTimeInterface;
use InvalidArgumentException;

/**
 * @internal
 */
final class LogLine
{
    private string $logLine;

    private DateTimeImmutable $createdAt;

    public function __construct(string $logLine)
    {
        $this->extract($logLine);
    }

    public function getLogLine(): string
    {
        return $this->logLine;
    }

    public function appendLogLine(string $logLine): void
    {
        $this->logLine .= PHP_EOL . $logLine;
    }

    public function getCreatedAt(): DateTimeImmutable
    {
        return $this->createdAt;
    }

    private function extract(string $logLine): void
    {
        $logLine = trim($logLine);
        $dateTimeString = substr($logLine, 0, 25);
        $log = substr($logLine, 27);
        $dateTime = DateTimeImmutable::createFromFormat(DateTimeInterface::ATOM, $dateTimeString);

        if ($dateTime === false) {
            throw new InvalidArgumentException('Invalid Time Format given');
        }

        $this->createdAt = $dateTime;
        $this->logLine = $log;
    }
}
