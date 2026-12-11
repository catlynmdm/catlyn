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

namespace Catlyn\Tool;

use Catlyn;
use Throwable;

final class Serialize
{
    protected static array $loopFilterProcessedObjects = [];

    public static function serialize(mixed $data): string
    {
        return serialize($data);
    }

    /**
     * Classes that may always be restored by {@see unserializeTrusted()}.
     */
    private const DEFAULT_TRUSTED_CLASSES = [
        \stdClass::class,
        \DateTime::class,
        \DateTimeImmutable::class,
        \DateTimeZone::class,
        \DateInterval::class,
        \Carbon\Carbon::class,
        \Carbon\CarbonImmutable::class,
        \Carbon\CarbonTimeZone::class,
        \Carbon\CarbonInterval::class,
        \Carbon\CarbonPeriod::class,
        \Carbon\CarbonPeriodImmutable::class,
        \DatePeriod::class,
    ];

    /**
     * Namespaces whose classes (and subclasses of them) may be restored by {@see unserializeTrusted()}.
     */
    private const DEFAULT_TRUSTED_NAMESPACES = [
        'Catlyn\\Model\\',
        'Catlyn\\ValueObject\\',
    ];

    /**
     * Extra classes or namespaces (ending with a backslash) configured by the project,
     * see catlyn.security.trusted_serialized_classes
     *
     * @var string[]
     */
    private static array $additionalTrusted = [];

    /**
     * Unserializes data. By default no objects are restored at all: objects in the data become
     * __PHP_Incomplete_Class instances. Pass a list of class names (or true, only for data that
     * cannot be influenced from outside) when objects are expected.
     *
     * For element data (versions, recycle bin, editing sessions, ...) use {@see unserializeTrusted()}.
     *
     * @param string[]|bool $allowedClasses
     */
    public static function unserialize(?string $data = null, array|bool $allowedClasses = false): mixed
    {
        if ($data) {
            $data = unserialize($data, ['allowed_classes' => $allowedClasses]);
        }

        return $data;
    }

    /**
     * Unserializes data that legitimately contains Catlyn model objects (elements, field values, ...).
     *
     * Only the classes found in the data that belong to Catlyn\Model, Catlyn\ValueObject, subclasses of them,
     * a small set of date classes and the classes/namespaces configured in
     * catlyn.security.trusted_serialized_classes are restored. Any other class becomes __PHP_Incomplete_Class,
     * so gadget chains from dependencies cannot be triggered.
     *
     * @param string[] $additionalTypes classes or interfaces whose implementations are allowed for this call as well
     */
    public static function unserializeTrusted(?string $data = null, array $additionalTypes = []): mixed
    {
        if ($data) {
            $data = unserialize($data, ['allowed_classes' => self::getTrustedClassesIn($data, $additionalTypes)]);
        }

        return $data;
    }

    /**
     * Returns the class names referenced in a serialized string that may be restored by {@see unserializeTrusted()}.
     *
     * @param string[] $additionalTypes
     *
     * @return string[]
     *
     * @internal
     */
    public static function getTrustedClassesIn(string $data, array $additionalTypes = []): array
    {
        // superset of all class names in the payload (objects, custom serialized objects and enums);
        // false positives from string contents are harmless, they still have to pass isTrustedClass()
        if (!preg_match_all('/[OCE]:\d+:"([^"]+)"/', $data, $matches)) {
            return [];
        }

        $allowed = [];
        foreach (array_unique($matches[1]) as $class) {
            // enums are serialized as "Class:Case"
            $class = explode(':', $class, 2)[0];
            if (!isset($allowed[strtolower($class)]) && self::isTrustedClass($class, $additionalTypes)) {
                $allowed[strtolower($class)] = $class;
            }
        }

        return array_values($allowed);
    }

    /**
     * @param string[] $additionalTypes
     *
     * @internal
     */
    public static function isTrustedClass(string $class, array $additionalTypes = []): bool
    {
        $class = ltrim($class, '\\');
        if (!preg_match('/^[a-zA-Z_\x80-\xff][a-zA-Z0-9_\x80-\xff]*(\\\\[a-zA-Z_\x80-\xff][a-zA-Z0-9_\x80-\xff]*)*$/D', $class)) {
            return false;
        }

        $trustedClasses = [];
        $trustedNamespaces = self::DEFAULT_TRUSTED_NAMESPACES;
        foreach (array_merge(self::DEFAULT_TRUSTED_CLASSES, self::$additionalTrusted) as $entry) {
            if (str_ends_with($entry, '\\')) {
                $trustedNamespaces[] = $entry;
            } else {
                $trustedClasses[] = strtolower($entry);
            }
        }

        $matches = static function (string $name) use ($trustedClasses, $trustedNamespaces): bool {
            $lowerName = strtolower($name);
            if (in_array($lowerName, $trustedClasses, true)) {
                return true;
            }
            foreach ($trustedNamespaces as $namespace) {
                if (str_starts_with($lowerName, strtolower($namespace))) {
                    return true;
                }
            }

            return false;
        };

        if ($matches($class)) {
            return true;
        }

        // subclasses of trusted classes, e.g. model class overrides in the project namespace
        if (!class_exists($class) && !enum_exists($class)) {
            return false;
        }

        foreach ($additionalTypes as $type) {
            if (is_a($class, $type, true)) {
                return true;
            }
        }

        foreach (class_parents($class) ?: [] as $parent) {
            if ($matches($parent)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param string[] $classes class names or namespaces (ending with a backslash)
     *
     * @internal
     */
    public static function setAdditionalTrustedClasses(array $classes): void
    {
        self::$additionalTrusted = array_values(array_map(
            static fn (string $class) => ltrim($class, '\\'),
            $classes
        ));
    }

    /**
     * @internal
     *
     * Shortcut to access the admin serializer
     *
     */
    public static function getAdminSerializer(): \Symfony\Component\Serializer\Serializer
    {
        return Catlyn::getContainer()->get('catlyn_admin.serializer');
    }

    /**
     * @internal
     *
     * this is a special json encoder that avoids recursion errors
     * especially for catlyn models that contain massive self referencing objects
     *
     *
     */
    public static function removeReferenceLoops(mixed $data): mixed
    {
        self::$loopFilterProcessedObjects = []; // reset

        return self::loopFilterCycles($data);
    }

    protected static function loopFilterCycles(mixed $element): mixed
    {
        if (is_array($element)) {
            foreach ($element as &$value) {
                $value = self::loopFilterCycles($value);
            }
        } elseif (is_object($element)) {
            try {
                $clone = clone $element; // do not modify the original object
            } catch (Throwable $e) {
                return sprintf('"* NON-CLONEABLE (%s): %s *"', get_class($element), $e->getMessage());
            }

            if (in_array($element, self::$loopFilterProcessedObjects, true)) {
                return '"* RECURSION (' . get_class($element) . ') *"';
            }

            self::$loopFilterProcessedObjects[] = $element;

            $propCollection = get_object_vars($clone);

            foreach ($propCollection as $name => $propValue) {
                if (!str_starts_with((string) $name, "\0")) {
                    $clone->$name = self::loopFilterCycles($propValue);
                }
            }

            array_splice(self::$loopFilterProcessedObjects, array_search($element, self::$loopFilterProcessedObjects, true), 1);

            return $clone;
        }

        return $element;
    }
}
