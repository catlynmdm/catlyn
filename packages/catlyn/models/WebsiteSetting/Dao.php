<?php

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

namespace Catlyn\Model\WebsiteSetting;

use Catlyn\Model;
use Catlyn\Model\Exception\NotFoundException;
use Catlyn\Model\WebsiteSetting;

/**
 * @internal
 *
 * @property WebsiteSetting $model
 */
class Dao extends Model\Dao\AbstractDao
{
    /**
     * @throws NotFoundException
     */
    public function getById(?int $id = null): void
    {
        if ($id != null) {
            $this->model->setId($id);
        }

        $data = $this->db->fetchAssociative('SELECT * FROM website_settings WHERE id = ?', [$this->model->getId()]);

        if ($data) {
            $this->assignVariablesToModel($data);
        } else {
            throw new NotFoundException('Website Setting with id: ' . $this->model->getId() . ' does not exist');
        }
    }

    /**
     * @throws NotFoundException
     */
    public function getByName(?string $name = null, ?int $siteId = null, ?string $language = null): void
    {
        if ($name != null) {
            $this->model->setName($name);
        }
        $data = $this->db->fetchAssociative(
            "SELECT *
            FROM website_settings
            WHERE name = ?
                AND (
                    siteId IS NULL
                    OR siteId = 0
                    OR siteId = ?
                )
                AND (
                    language IS NULL
                    OR language = ''
                    OR language = ?
                )
            ORDER BY CONCAT(siteId, language) DESC, siteId DESC, language DESC",
            [$this->model->getName(), $siteId, $language]
        );

        if ($data) {
            $this->assignVariablesToModel($data);
        } else {
            throw new NotFoundException('Website Setting with name: ' . $this->model->getName() . ' does not exist');
        }
    }

    public function save(): void
    {
        if ($this->model->getId()) {
            $this->update();
        } else {
            $this->create();
        }
    }

    public function delete(): void
    {
        $this->db->delete('website_settings', ['id' => $this->model->getId()]);
        $this->model->clearDependentCache();
    }

    public function update(): void
    {
        $ts = time();
        $this->model->setModificationDate($ts);

        $dataRaw = $this->model->getObjectVars();
        $data = [];

        foreach ($dataRaw as $key => $value) {
            if (in_array($key, $this->getValidTableColumns('website_settings'))) {
                $data[$key] = $value;
            }
        }

        $this->db->update('website_settings', $data, ['id' => $this->model->getId()]);

        $this->model->clearDependentCache();
    }

    public function create(): void
    {
        $ts = time();
        $this->model->setModificationDate($ts);
        $this->model->setCreationDate($ts);

        $this->db->insert('website_settings', ['name' => $this->model->getName(), 'siteId' => $this->model->getSiteId()]);

        $this->model->setId((int) $this->db->lastInsertId());

        $this->update();
    }
}
