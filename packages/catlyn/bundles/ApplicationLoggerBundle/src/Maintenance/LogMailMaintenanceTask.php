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

namespace Catlyn\Bundle\ApplicationLoggerBundle\Maintenance;

use Doctrine\DBAL\Connection;
use Catlyn\Bundle\ApplicationLoggerBundle\Handler\ApplicationLoggerDb;
use Catlyn\Config;
use Catlyn\Maintenance\TaskInterface;
use Symfony\Component\Mime\Address;

/**
 * @internal
 */
class LogMailMaintenanceTask implements TaskInterface
{
    private Connection $db;

    private Config $config;

    public function __construct(Connection $db, Config $config)
    {
        $this->db = $db;
        $this->config = $config;
    }

    public function execute(): void
    {

        if (!empty($this->config['applicationlog']['mail_notification']['send_log_summary'])) {
            $receivers = preg_split('/,|;/', $this->config['applicationlog']['mail_notification']['mail_receiver']);

            array_walk($receivers, function (&$value) {
                $value = trim($value);
            });

            // getting the enums from priority
            $priorityColumnDefinition = $this->db->fetchAllAssociative(
                'SHOW COLUMNS FROM ' .ApplicationLoggerDb::TABLE_NAME. " LIKE 'priority'"
            );

            // type is the actual enum values
            $columnType = reset($priorityColumnDefinition)['Type'];

            // remove unnecessary noise
            $enumValue = explode(',', str_replace(['enum(', ')'], '', $columnType));

            $logLevel = (int)($this->config['applicationlog']['mail_notification']['filter_priority'] ?? null);

            $logLevels = [];
            for ($i = 0; $i < $logLevel + 1; $i++) {
                $logLevels[] = $enumValue[$i];
            }

            $query = 'SELECT * FROM '
                . ApplicationLoggerDb::TABLE_NAME
                . ' WHERE maintenanceChecked IS NULL '
                . 'AND priority IN('
                . implode(',', $logLevels)
                . ') '
                . 'ORDER BY id DESC';

            $rows = $this->db->fetchAllAssociative($query);
            $limit = 100;
            $rowsProcessed = 0;

            $rowCount = count($rows);
            if ($rowCount) {
                while ($rowsProcessed < $rowCount) {
                    $entries = [];

                    if ($rowCount <= $limit) {
                        $entries = $rows;
                    } else {
                        for ($i = $rowsProcessed; $i < $rowCount && count($entries) < $limit; $i++) {
                            $entries[] = $rows[$i];
                        }
                    }

                    $rowsProcessed += count($entries);

                    // log entries hold request data: escape them and never render them as a template
                    $html = htmlspecialchars(var_export($entries, true), ENT_QUOTES);
                    $html = "<pre>$html</pre>";
                    $mail = new \Catlyn\Mail();
                    $mail->setIgnoreDebugMode(true);
                    $mail->html($html);
                    foreach ($receivers as $receiver) {
                        $mail->addTo(new Address($receiver, $receiver));
                    }
                    $mail->subject('Error Log '.\Catlyn\Tool::getHostUrl());
                    $mail->sendWithoutRendering();
                }
            }
        }

        // flag them as checked, regardless if email notifications are enabled or not
        // otherwise, when activating email notifications, you'll receive all log-messages from the past and not
        // since the point when you enabled the notifications
        $this->db->executeQuery(
            'UPDATE '
            . ApplicationLoggerDb::TABLE_NAME
            . ' SET maintenanceChecked = 1 '
            . 'WHERE maintenanceChecked != 1 '
            . 'OR maintenanceChecked IS NULL'
        );
    }
}
