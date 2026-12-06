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

namespace Catlyn\Security\Hasher\Factory;

use ReflectionClass;
use Symfony\Component\PasswordHasher\Hasher\PasswordHasherFactoryInterface;
use Symfony\Component\PasswordHasher\PasswordHasherInterface;

/**
 * @internal
 */
abstract class AbstractHasherFactory implements PasswordHasherFactoryInterface
{
    /**
     * Hasher class name to build
     *
     */
    protected string $className;

    /**
     * Arguments passed to hasher constructor
     *
     * @var array
     */
    protected mixed $arguments = [];

    protected ?ReflectionClass $reflector = null;

    public function __construct(string $className, mixed $arguments = null)
    {
        $this->className = $className;

        if ($arguments) {
            if (!is_array($arguments)) {
                $arguments = [$arguments];
            }
        } else {
            $arguments = [];
        }

        $this->arguments = $arguments;
    }

    protected function buildPasswordHasher(ReflectionClass $reflectionClass): PasswordHasherInterface
    {
        /** @var PasswordHasherInterface $hasher */
        $hasher = $reflectionClass->newInstanceArgs($this->arguments);

        return $hasher;
    }

    protected function getReflector(): ReflectionClass
    {
        if (null === $this->reflector) {
            $this->reflector = new ReflectionClass($this->className);
        }

        return $this->reflector;
    }
}
