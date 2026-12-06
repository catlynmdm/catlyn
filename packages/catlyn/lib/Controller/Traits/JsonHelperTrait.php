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

namespace Catlyn\Controller\Traits;

use Catlyn\Serializer\Serializer as CatlynSerializer;
use Psr\Container\ContainerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Contracts\Service\Attribute\Required;

/**
 * @property ContainerInterface $container
 */
trait JsonHelperTrait
{
    protected CatlynSerializer $catlynSerializer;

    #[Required]
    public function setCatlynSerializer(CatlynSerializer $catlynSerializer): void
    {
        $this->catlynSerializer = $catlynSerializer;
    }

    /**
     * Returns a JsonResponse that uses the admin serializer
     *
     * @param mixed $data    The response data
     * @param int $status    The status code to use for the Response
     * @param array $headers Array of extra headers to add
     * @param array $context Context to pass to serializer when using serializer component
     *
     */
    public function jsonResponse(mixed $data, int $status = 200, array $headers = [], array $context = [], bool $useCatlynSerializer = true): JsonResponse
    {
        $json = $this->encodeJson($data, $context, JsonResponse::DEFAULT_ENCODING_OPTIONS, $useCatlynSerializer);

        return new JsonResponse($json, $status, $headers, true);
    }

    /**
     * Encodes data into JSON string
     *
     * @param mixed $data    The data to be encoded
     * @param array $context Context to pass to serializer when using serializer component
     * @param int $options   Options passed to json_encode
     */
    public function encodeJson(mixed $data, array $context = [], int $options = JsonResponse::DEFAULT_ENCODING_OPTIONS, bool $useCatlynSerializer = true): string
    {
        if ($useCatlynSerializer) {
            $serializer = $this->catlynSerializer;
        } else {
            $serializer = $this->container->get('serializer');
        }

        return $serializer->serialize($data, 'json', array_merge([
            'json_encode_options' => $options,
        ], $context));
    }

    /**
     * Decodes a JSON string into an array/object
     *
     * @param mixed $json       The data to be decoded
     * @param bool $associative Whether to decode into associative array or object
     * @param array $context    Context to pass to serializer when using serializer component
     */
    public function decodeJson(mixed $json, bool $associative = true, array $context = [], bool $useCatlynSerializer = true): mixed
    {
        if ($useCatlynSerializer) {
            $serializer = $this->catlynSerializer;
        } else {
            $serializer = $this->container->get('serializer');
        }

        if ($associative) {
            $context['json_decode_associative'] = true;
        }

        // @phpstan-ignore-next-line
        return $serializer->decode($json, 'json', $context);
    }
}
