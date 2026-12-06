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

namespace Catlyn\Bundle\GlossaryBundle\Twig\Extension;

use Catlyn\Bundle\GlossaryBundle\Tool\Processor;
use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;

/**
 * @internal
 */
class GlossaryExtension extends AbstractExtension
{
    private Processor $glossaryProcessor;

    public function __construct(Processor $glossaryProcessor)
    {
        $this->glossaryProcessor = $glossaryProcessor;
    }

    public function getFilters(): array
    {
        return [
            new TwigFilter('catlyn_glossary', [$this, 'applyGlossary'], ['is_safe' => ['html']]),
        ];
    }

    public function applyGlossary(string $string, array $options = []): string
    {
        if (!$string) {
            return $string;
        }

        return $this->glossaryProcessor->process($string, $options);
    }
}
