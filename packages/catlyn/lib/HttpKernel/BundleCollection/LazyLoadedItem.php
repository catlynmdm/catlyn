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

namespace Catlyn\HttpKernel\BundleCollection;

use InvalidArgumentException;
use Catlyn\Extension\Bundle\CatlynBundleInterface;
use Catlyn\HttpKernel\Bundle\DependentBundleInterface;
use Symfony\Component\HttpKernel\Bundle\BundleInterface;

class LazyLoadedItem extends AbstractItem
{
    private string $className;

    private ?BundleInterface $bundle = null;

    private static array $classImplementsCache = [];

    /**
     * LazyLoadedItem constructor.
     *
     */
    public function __construct(
        string $className,
        int $priority = 0,
        array $environments = [],
        string $source = self::SOURCE_PROGRAMATICALLY
    ) {
        if (!class_exists($className)) {
            throw new InvalidArgumentException(sprintf('The class "%s" does not exist', $className));
        }

        $this->className = $className;

        parent::__construct($priority, $environments, $source);
    }

    public function getBundleIdentifier(): string
    {
        return $this->className;
    }

    public function getBundle(): BundleInterface
    {
        if (null === $this->bundle) {
            $className = $this->className;

            $this->bundle = new $className;
        }

        return $this->bundle;
    }

    public function isCatlynBundle(): bool
    {
        if (null !== $this->bundle) {
            return $this->bundle instanceof CatlynBundleInterface;
        }

        // do not initialize bundle - check class instead
        return self::implementsInterface($this->className, CatlynBundleInterface::class);
    }

    public function registerDependencies(BundleCollection $collection): void
    {
        if (self::implementsInterface($this->className, DependentBundleInterface::class)) {
            /** @var class-string<DependentBundleInterface> $className */
            $className = $this->className;
            $className::registerDependentBundles($collection);
        }
    }

    private static function implementsInterface(string $className, string $interfaceName): bool
    {
        if (!isset(self::$classImplementsCache[$className])) {
            self::$classImplementsCache[$className] = class_implements($className);
        }

        return in_array($interfaceName, self::$classImplementsCache[$className]);
    }
}
