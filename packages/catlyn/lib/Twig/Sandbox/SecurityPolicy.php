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

namespace Catlyn\Twig\Sandbox;

use Catlyn\Model\Asset;
use Catlyn\Model\DataObject;
use ReflectionMethod;
use Twig\Markup;
use Twig\Sandbox\SecurityNotAllowedFilterError;
use Twig\Sandbox\SecurityNotAllowedFunctionError;
use Twig\Sandbox\SecurityNotAllowedMethodError;
use Twig\Sandbox\SecurityNotAllowedPropertyError;
use Twig\Sandbox\SecurityNotAllowedTagError;
use Twig\Sandbox\SecurityNotAllowedTestError;
use Twig\Sandbox\SecurityPolicyInterface;
use Twig\Template;

/**
 * Allow-list policy for Twig templates that users write in the admin (email subjects and
 * bodies, the class-definition Text layout).
 *
 * Tags, filters, functions and tests must be listed in the configuration. Object methods are
 * denied unless they are:
 * - listed in the configuration (catlyn.templating_engine.twig.sandbox_security_policy.methods),
 * - a non-static getter (get*, is*, has*) on a data-object value (objects, field collections,
 *   object bricks, localized fields, classification stores, Data\* value objects, layouts),
 * - one of a few read-only getters on assets and image thumbnails.
 * Public properties are denied unless listed in the configuration.
 */
final class SecurityPolicy implements SecurityPolicyInterface
{
    /**
     * Objects whose non-static get*, is* and has* methods may be called.
     */
    private const DATA_MODEL_CLASSES = [
        DataObject\AbstractObject::class,
        DataObject\Fieldcollection::class,
        DataObject\Fieldcollection\Data\AbstractData::class,
        DataObject\Objectbrick::class,
        DataObject\Objectbrick\Data\AbstractData::class,
        DataObject\Localizedfield::class,
        DataObject\Classificationstore::class,
        DataObject\ClassDefinition\Layout::class,
    ];

    private const DATA_MODEL_NAMESPACE = 'Catlyn\\Model\\DataObject\\Data\\';

    /**
     * Getters that are never allowed, even on data-model objects.
     */
    private const DENIED_METHODS = ['getdao', 'getresource'];

    /**
     * Read-only methods that may be called on assets and thumbnails.
     */
    private const ASSET_METHODS = [
        Asset::class => [
            '__tostring', 'getid', 'getkey', 'getfilename', 'getpath', 'getrealpath', 'getfullpath', 'getrealfullpath',
            'getfrontendpath', 'getfrontendfullpath', 'gettype', 'getmimetype', 'getfilesize', 'getcreationdate',
            'getmodificationdate', 'getmetadata', 'getcustomsetting',
        ],
        Asset\Image::class => ['getthumbnail', 'getwidth', 'getheight'],
        Asset\Video::class => ['getimagethumbnail', 'getwidth', 'getheight', 'getduration'],
        Asset\Image\Thumbnail::class => [
            '__tostring', 'getpath', 'getfrontendpath', 'gethtml', 'getimagetag', 'getmedia', 'getwidth', 'getheight',
            'getmimetype',
        ],
        Asset\Video\ImageThumbnail::class => [
            '__tostring', 'getpath', 'getfrontendpath', 'gethtml', 'getimagetag', 'getwidth', 'getheight', 'getmimetype',
        ],
    ];

    private array $allowedTags;

    private array $allowedFilters;

    private array $allowedFunctions;

    private array $allowedTests;

    /**
     * @var array<string, string[]> class name => lower-case method names
     */
    private array $allowedMethods = [];

    /**
     * @var array<string, string[]> class name => property names
     */
    private array $allowedProperties;

    /**
     * @param string[] $allowedTags
     * @param string[] $allowedFilters
     * @param string[] $allowedFunctions
     * @param string[] $allowedTests
     * @param array<string, string[]|string> $allowedMethods class name => method names
     * @param array<string, string[]|string> $allowedProperties class name => property names
     */
    public function __construct(
        array $allowedTags = [],
        array $allowedFilters = [],
        array $allowedFunctions = [],
        array $allowedTests = [],
        array $allowedMethods = [],
        array $allowedProperties = []
    ) {
        $this->allowedTags = $allowedTags;
        $this->allowedFilters = $allowedFilters;
        $this->allowedFunctions = $allowedFunctions;
        $this->allowedTests = $allowedTests;
        $this->setAllowedMethods($allowedMethods);
        $this->setAllowedProperties($allowedProperties);
    }

    public function setAllowedTags(array $tags): void
    {
        $this->allowedTags = $tags;
    }

    public function setAllowedFilters(array $filters): void
    {
        $this->allowedFilters = $filters;
    }

    public function setAllowedFunctions(array $functions): void
    {
        $this->allowedFunctions = $functions;
    }

    public function setAllowedTests(array $tests): void
    {
        $this->allowedTests = $tests;
    }

    /**
     * @param array<string, string[]|string> $methods class name => method names
     */
    public function setAllowedMethods(array $methods): void
    {
        $this->allowedMethods = [];
        foreach ($methods as $class => $m) {
            $this->allowedMethods[ltrim((string) $class, '\\')] = array_map('strtolower', is_array($m) ? $m : [$m]);
        }
    }

    /**
     * @param array<string, string[]|string> $properties class name => property names
     */
    public function setAllowedProperties(array $properties): void
    {
        $this->allowedProperties = [];
        foreach ($properties as $class => $p) {
            $this->allowedProperties[ltrim((string) $class, '\\')] = is_array($p) ? $p : [$p];
        }
    }

    /**
     * @return string[]
     */
    public function getAllowedFilters(): array
    {
        return $this->allowedFilters;
    }

    /**
     * @return string[]
     */
    public function getAllowedFunctions(): array
    {
        return $this->allowedFunctions;
    }

    /**
     * @return string[]
     */
    public function getAllowedTests(): array
    {
        return $this->allowedTests;
    }

    /**
     * @param string[] $tags
     * @param string[] $filters
     * @param string[] $functions
     * @param string[] $tests
     */
    public function checkSecurity($tags, $filters, $functions, array $tests = []): void
    {
        foreach ($tags as $tag) {
            if (!in_array($tag, $this->allowedTags, true)) {
                throw new SecurityNotAllowedTagError(sprintf('Tag "%s" is not allowed.', $tag), $tag);
            }
        }

        foreach ($filters as $filter) {
            if (!in_array($filter, $this->allowedFilters, true)) {
                throw new SecurityNotAllowedFilterError(sprintf('Filter "%s" is not allowed.', $filter), $filter);
            }
        }

        foreach ($functions as $function) {
            if (!in_array($function, $this->allowedFunctions, true)) {
                throw new SecurityNotAllowedFunctionError(sprintf('Function "%s" is not allowed.', $function), $function);
            }
        }

        foreach ($tests as $test) {
            if (!in_array($test, $this->allowedTests, true)) {
                throw new SecurityNotAllowedTestError(sprintf('Test "%s" is not allowed.', $test), $test);
            }
        }
    }

    /**
     * @param object $obj
     * @param string $method
     */
    public function checkMethodAllowed($obj, $method): void
    {
        if (!$this->isMethodAllowed($obj, (string) $method)) {
            $class = $obj::class;

            throw new SecurityNotAllowedMethodError(sprintf('Calling "%s" method on a "%s" object is not allowed.', $method, $class), $class, (string) $method);
        }
    }

    /**
     * @param object $obj
     * @param string $property
     */
    public function checkPropertyAllowed($obj, $property): void
    {
        foreach ($this->allowedProperties as $class => $properties) {
            if ($obj instanceof $class && in_array((string) $property, $properties, true)) {
                return;
            }
        }

        $class = $obj::class;

        throw new SecurityNotAllowedPropertyError(sprintf('Calling "%s" property on a "%s" object is not allowed.', $property, $class), $class, (string) $property);
    }

    private function isMethodAllowed(object $obj, string $method): bool
    {
        $lcMethod = strtolower($method);

        if ($obj instanceof Template) {
            return true;
        }

        if ($obj instanceof Markup) {
            return $lcMethod !== '__construct' && $lcMethod !== 'withcontent';
        }

        // only real, public, non-static methods: no __call() / __callStatic() magic, no static finders
        if (!method_exists($obj, $method)) {
            return false;
        }
        $reflection = new ReflectionMethod($obj, $method);
        if (!$reflection->isPublic() || $reflection->isStatic()) {
            return false;
        }

        foreach ($this->allowedMethods as $class => $methods) {
            if ($obj instanceof $class && in_array($lcMethod, $methods, true)) {
                return true;
            }
        }

        if (in_array($lcMethod, self::DENIED_METHODS, true)) {
            return false;
        }

        foreach (self::ASSET_METHODS as $class => $methods) {
            if ($obj instanceof $class && in_array($lcMethod, $methods, true)) {
                return true;
            }
        }

        if (!$this->isDataModelObject($obj)) {
            return false;
        }

        return $lcMethod === '__tostring' || preg_match('/^(get|is|has)[A-Z0-9_]/', $method) === 1;
    }

    private function isDataModelObject(object $obj): bool
    {
        if (str_starts_with($obj::class, self::DATA_MODEL_NAMESPACE)) {
            return true;
        }

        foreach (self::DATA_MODEL_CLASSES as $class) {
            if ($obj instanceof $class) {
                return true;
            }
        }

        return false;
    }
}
