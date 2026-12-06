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

namespace Catlyn\Twig\Extension;

use Catlyn\Twig\Extension\Templating\Inc;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

/**
 * @internal
 */
class SubrequestExtension extends AbstractExtension
{
    protected Inc $incHelper;

    public function __construct(Inc $incHelper)
    {
        $this->incHelper = $incHelper;
    }

    public function getFunctions(): array
    {
        // as runtime extension classes are invokable, we can pass them directly as callable
        return [
            new TwigFunction('catlyn_inc', $this->incHelper, [
                'is_safe' => ['html'],
            ]),
        ];
    }
}
