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

namespace Catlyn\SearchClient;

use Catlyn\SearchClient\Exception\ClientException;

interface SearchClientInterface
{
    /**
     * @throws ClientException
     */
    public function create(array $params): array;

    /**
     * @throws ClientException
     */
    public function search(array $params): array;

    /**
     * @throws ClientException
     */
    public function get(array $params): array;

    /**
     * @throws ClientException
     */
    public function exists(array $params): bool;

    /**
     * @throws ClientException
     */
    public function count(array $params): array;

    /**
     * @throws ClientException
     */
    public function index(array $params): array;

    /**
     * @throws ClientException
     */
    public function bulk(array $params): array;

    /**
     * @throws ClientException
     */
    public function delete(array $params): array;

    /**
     * @throws ClientException
     */
    public function updateByQuery(array $params): array;

    /**
     * @throws ClientException
     */
    public function deleteByQuery(array $params): array;

    /**
     * @throws ClientException
     */
    public function createIndex(array $params): array;

    /**
     * @throws ClientException
     */
    public function openIndex(array $params): array;

    /**
     * @throws ClientException
     */
    public function closeIndex(array $params): array;

    /**
     * @throws ClientException
     */
    public function getAllIndices(array $params): array;

    /**
     * @throws ClientException
     */
    public function existsIndex(array $params): bool;

    /**
     * @throws ClientException
     */
    public function reIndex(array $params): array;

    /**
     * @throws ClientException
     */
    public function refreshIndex(array $params = []): array;

    /**
     * @throws ClientException
     */
    public function flushIndex(array $params = []): array;

    /**
     * @throws ClientException
     */
    public function deleteIndex(array $params): array;

    /**
     * @throws ClientException
     */
    public function existsIndexAlias(array $params): bool;

    /**
     * @throws ClientException
     */
    public function getIndexAlias(array $params): array;

    /**
     * @throws ClientException
     */
    public function deleteIndexAlias(array $params): array;

    /**
     * @throws ClientException
     */
    public function getAllIndexAliases(array $params): array;

    /**
     * @throws ClientException
     */
    public function updateIndexAliases(array $params): array;

    /**
     * @throws ClientException
     */
    public function putIndexMapping(array $params): array;

    /**
     * @throws ClientException
     */
    public function getIndexMapping(array $params): array;

    /**
     * @throws ClientException
     */
    public function getIndexSettings(array $params): array;

    /**
     * @throws ClientException
     */
    public function putIndexSettings(array $params): array;

    /**
     * @throws ClientException
     */
    public function getIndexStats(array $params): array;
}
