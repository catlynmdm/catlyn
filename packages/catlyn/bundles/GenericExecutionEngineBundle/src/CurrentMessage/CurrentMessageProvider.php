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

namespace Catlyn\Bundle\GenericExecutionEngineBundle\CurrentMessage;

use JsonException;
use Catlyn\Bundle\GenericExecutionEngineBundle\Exception\InvalidJsonMessageException;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * @internal
 */
final class CurrentMessageProvider implements CurrentMessageProviderInterface
{
    public function __construct(
        private readonly TranslatorInterface $translator
    ) {
    }

    public function getTranslationMessages(string $key, array $parameters = [], ?string $domain = null): MessageInterface
    {
        return new TranslationMessage($key, $parameters, $domain, $this->translator);
    }

    public function getPlainMessage(string $message): MessageInterface
    {
        return new PlainMessage($message);
    }

    public function getMessageFromSerializedString(string $message): MessageInterface
    {
        try {
            $message = json_decode($message, true, 512, JSON_THROW_ON_ERROR);
            if (!isset($message['key'], $message['domain'], $message['params']) || !is_array($message['params'])) {
                throw new InvalidJsonMessageException(
                    'Message is not a valid json translation object. Missing key, parameters or domain.'
                );
            }

            return new TranslationMessage($message['key'], $message['params'], $message['domain'], $this->translator);

        } catch (JsonException) {
            return new PlainMessage($message);
        }
    }
}
