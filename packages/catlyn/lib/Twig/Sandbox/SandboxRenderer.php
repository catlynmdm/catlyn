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

use Twig\Environment;
use Twig\Error\RuntimeError;
use Twig\Extension\AbstractExtension;
use Twig\Loader\ArrayLoader;
use Twig\RuntimeLoader\RuntimeLoaderInterface;
use Twig\Sandbox\Sandbox;

/**
 * Renders Twig templates that users write in the admin (email subjects and bodies, the
 * class-definition Text layout) in a dedicated, sandboxed Twig environment.
 *
 * The environment only knows Twig's core tags, filters, functions and tests plus the filters,
 * functions and tests that the security policy allows (copied from the application's Twig
 * environment). It has no globals, no template loader and no cache. The sandbox is always on,
 * so the main Twig environment is never switched into sandbox mode.
 */
final class SandboxRenderer
{
    /**
     * @var array<string, Sandbox>
     */
    private array $sandboxes = [];

    public function __construct(
        private readonly Environment $twig,
        private readonly SecurityPolicy $policy,
    ) {
    }

    /**
     * @param array<string, mixed> $context
     * @param bool $autoescape escape printed variables as HTML (true) or not at all (false)
     *
     * @throws \Twig\Error\Error
     */
    public function render(string $template, array $context = [], bool $autoescape = true, ?string $name = null): string
    {
        return $this->getSandbox($autoescape)->createTemplate($template, $name)->render($context);
    }

    private function getSandbox(bool $autoescape): Sandbox
    {
        $key = $autoescape ? 'html' : 'none';

        return $this->sandboxes[$key] ??= $this->createSandbox($autoescape);
    }

    private function createSandbox(bool $autoescape): Sandbox
    {
        $options = [
            'autoescape' => $autoescape ? 'html' : false,
            'charset' => $this->twig->getCharset(),
            'strict_variables' => false,
            'debug' => false,
            'cache' => false,
        ];

        // Twig's core extensions are present in every environment, only add what they lack
        $core = new Environment(new ArrayLoader(), $options);

        $filters = [];
        foreach ($this->policy->getAllowedFilters() as $name) {
            if (!$core->getFilter($name) && ($filter = $this->twig->getFilter($name))) {
                $filters[] = $filter;
            }
        }

        $functions = [];
        foreach ($this->policy->getAllowedFunctions() as $name) {
            if (!$core->getFunction($name) && ($function = $this->twig->getFunction($name))) {
                $functions[] = $function;
            }
        }

        $tests = [];
        foreach ($this->policy->getAllowedTests() as $name) {
            if (!$core->getTest($name) && ($test = $this->twig->getTest($name))) {
                $tests[] = $test;
            }
        }

        $environment = new Environment(new ArrayLoader(), $options);
        $environment->addExtension(new class($filters, $functions, $tests) extends AbstractExtension {
            public function __construct(private array $filters, private array $functions, private array $tests)
            {
            }

            public function getFilters(): array
            {
                return $this->filters;
            }

            public function getFunctions(): array
            {
                return $this->functions;
            }

            public function getTests(): array
            {
                return $this->tests;
            }
        });

        // runtimes of the copied filters and functions come from the application's environment
        $twig = $this->twig;
        $environment->addRuntimeLoader(new class($twig) implements RuntimeLoaderInterface {
            public function __construct(private Environment $twig)
            {
            }

            /**
             * @param class-string $class
             */
            public function load(string $class): ?object
            {
                try {
                    return $this->twig->getRuntime($class);
                } catch (RuntimeError) {
                    return null;
                }
            }
        });

        return new Sandbox($environment, $this->policy);
    }
}
