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

namespace Catlyn;

use const PHP_SAPI;
use InvalidArgumentException;
use Catlyn;
use Catlyn\Model\DataObject;
use Catlyn\Model\Document;
use Catlyn\Tool\Admin;
use Catlyn\Tool\MaintenanceModeHelperInterface;
use Symfony\Component\Dotenv\Dotenv;
use Symfony\Component\ErrorHandler\Debug;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\KernelInterface;

class Bootstrap
{
    /**
     * @internal
     */
    public static bool $isInstaller = false;

    public static function startup(): Kernel|\App\Kernel|KernelInterface
    {
        self::setProjectRoot();
        self::bootstrap();
        $kernel = self::kernel();

        return $kernel;
    }

    public static function startupCli(): Kernel|KernelInterface
    {
        // ensure the cli arguments are set
        if (!isset($_SERVER['argv'])) {
            $_SERVER['argv'] = [];
        }

        self::setProjectRoot();
        self::bootstrap();

        $workingDirectory = getcwd();
        chdir(__DIR__);

        // init shell verbosity as 0 - this would normally be handled by the console application,
        // but as we boot the kernel early the kernel initializes this to 3 (verbose) by default
        putenv('SHELL_VERBOSITY=0');
        $_ENV['SHELL_VERBOSITY'] = 0;
        $_SERVER['SHELL_VERBOSITY'] = 0;

        /** @var \Catlyn\Kernel $kernel */
        $kernel = self::kernel();

        if (is_readable($workingDirectory)) {
            chdir($workingDirectory);
        }

        // activate inheritance for cli-scripts
        Catlyn::unsetAdminMode();
        Document::setHideUnpublished(true);
        DataObject::setHideUnpublished(true);
        DataObject::setGetInheritedValues(true);
        DataObject\Localizedfield::setGetFallbackValues(true);

        // Catlyn\Console handles maintenance mode through the AbstractCommand
        $catlynConsole = (defined('CATLYN_CONSOLE') && true === CATLYN_CONSOLE);
        if (!$catlynConsole) {
            $maintenanceModeHelper = $kernel->getContainer()->get(MaintenanceModeHelperInterface::class);
            // skip if maintenance mode is on and the flag is not set
            if (($maintenanceModeHelper->isActive() || Admin::isInMaintenanceMode()) &&
                !in_array('--ignore-maintenance-mode', $_SERVER['argv'])) {
                die("in maintenance mode -> skip\nset the flag --ignore-maintenance-mode to force execution\n");
            }
        }

        return $kernel;
    }

    public static function setProjectRoot(): void
    {
        // this should already be defined at this point, but we include a fallback for backwards compatibility here
        if (!defined('CATLYN_PROJECT_ROOT')) {
            define(
                'CATLYN_PROJECT_ROOT',
                $_SERVER['CATLYN_PROJECT_ROOT'] ?? $_ENV['CATLYN_PROJECT_ROOT'] ??
                $_SERVER['REDIRECT_CATLYN_PROJECT_ROOT'] ?? $_ENV['REDIRECT_CATLYN_PROJECT_ROOT'] ??
                realpath(__DIR__ . '/../../../..')
            );
        }
    }

    public static function bootstrap(): void
    {
        $isCli = in_array(PHP_SAPI, ['cli', 'phpdbg', 'embed'], true);

        // BC Layer when using the public/index.php without symfony runtime catlyn/skeleton #128 OR without catlyn/skeleton #183 (< 11.0.4)
        if (!Tool::hasCurrentRequest() && !$isCli && !isset($_ENV['SYMFONY_DOTENV_VARS'])) {
            trigger_deprecation(
                'catlyn/skeleton',
                '11.2.0',
                'For consistency purpose, it is recommended to use the autoload from Symfony Runtime.
                When using it, the line "Bootstrap::bootstrap();" in `public/index.php` should be moved just above "$kernel = Bootstrap::kernel();" and within the closure'
            );
            self::bootDotEnvVariables();
        }

        // BC Layer when using bin/console without symfony runtime, exclude installer script
        if ($isCli && !isset($_ENV['SYMFONY_DOTENV_VARS']) && !self::$isInstaller) {
            trigger_deprecation(
                'catlyn/skeleton',
                '11.2.0',
                'For consistency purpose, it is recommended to use the autoload from Symfony Runtime in project root "bin/console"'
            );
            self::bootDotEnvVariables();
        }

        // Installer
        // Keep this block unless core is requiring symfony runtime as mandatory and catlyn-install is adapted
        if ($isCli && !isset($_ENV['SYMFONY_DOTENV_VARS']) && self::$isInstaller) {
            self::bootDotEnvVariables();
        }

        self::defineConstants();

        // load a startup file if it exists - this is a good place to preconfigure the system
        // before the kernel is loaded - e.g. to set trusted proxies on the request object
        $startupFile = CATLYN_PROJECT_ROOT . '/config/catlyn/startup.php';
        if (file_exists($startupFile)) {
            include_once $startupFile;
        }

        if (false === $isCli) {
            self::setTrustedProxies();
        }
    }

    /**
     * @deprecated only for compatibility reasons, will be removed in Catlyn 12
     */
    private static function bootDotEnvVariables(): void
    {
        if (class_exists('Symfony\Component\Dotenv\Dotenv')) {
            (new Dotenv())->bootEnv(CATLYN_PROJECT_ROOT . '/.env');
        }
    }

    private static function setTrustedProxies(): void
    {
        // see https://github.com/symfony/recipes/blob/master/symfony/framework-bundle/4.2/public/index.php#L15
        if ($trustedProxies = $_SERVER['TRUSTED_PROXIES'] ?? false) {
            Request::setTrustedProxies(explode(',', $trustedProxies), Request::HEADER_X_FORWARDED_FOR | Request::HEADER_X_FORWARDED_PORT | Request::HEADER_X_FORWARDED_PROTO);
        }
        if ($trustedHosts = $_SERVER['TRUSTED_HOSTS'] ?? false) {
            Request::setTrustedHosts([$trustedHosts]);
        }
    }

    public static function defineConstants(): void
    {
        // make sure $_SERVER contains all values of $_ENV
        $_SERVER += $_ENV;

        // load custom constants
        $customConstantsFile = CATLYN_PROJECT_ROOT . '/config/catlyn/constants.php';
        if (file_exists($customConstantsFile)) {
            include_once $customConstantsFile;
        }

        $resolveConstant = function (string $name, $default, bool $define = true) {
            // return constant if defined
            if (defined($name)) {
                return constant($name);
            }

            $value = $_SERVER[$name] ?? $default;
            if ($define) {
                define($name, $value);
            }

            return $value;
        };

        // basic paths
        $resolveConstant('CATLYN_COMPOSER_PATH', CATLYN_PROJECT_ROOT . '/vendor');
        $resolveConstant('CATLYN_COMPOSER_FILE_PATH', CATLYN_PROJECT_ROOT);
        $resolveConstant('CATLYN_PATH', realpath(__DIR__ . '/..'));
        $resolveConstant('CATLYN_WEB_ROOT', CATLYN_PROJECT_ROOT . '/public');
        $resolveConstant('CATLYN_PRIVATE_VAR', CATLYN_PROJECT_ROOT . '/var');

        // special directories for tests
        // test mode can bei either controlled by a constant or an env variable
        $testMode = (bool)$resolveConstant('CATLYN_TEST', false, false);
        if ($testMode) {
            // override and initialize directories
            $resolveConstant('CATLYN_CLASS_DIRECTORY', CATLYN_PATH . '/tests/_output/var/classes');

            if (!defined('CATLYN_TEST')) {
                define('CATLYN_TEST', true);
            }
        }

        // paths relying on basic paths above
        $resolveConstant('CATLYN_CUSTOM_CONFIGURATION_DIRECTORY', CATLYN_PROJECT_ROOT . '/config/catlyn');
        $resolveConstant('CATLYN_CUSTOM_CONFIGURATION_CLASS_DEFINITION_DIRECTORY', CATLYN_CUSTOM_CONFIGURATION_DIRECTORY . '/classes');
        $resolveConstant('CATLYN_CONFIGURATION_DIRECTORY', CATLYN_PRIVATE_VAR . '/config');
        $resolveConstant('CATLYN_LOG_DIRECTORY', CATLYN_PRIVATE_VAR . '/log');
        $resolveConstant('CATLYN_CACHE_DIRECTORY', CATLYN_PRIVATE_VAR . '/cache/catlyn');
        $resolveConstant('CATLYN_SYMFONY_CACHE_DIRECTORY', CATLYN_PRIVATE_VAR . '/cache');
        $resolveConstant('CATLYN_CLASS_DIRECTORY', CATLYN_PRIVATE_VAR . '/classes');
        $resolveConstant('CATLYN_CLASS_DEFINITION_DIRECTORY', CATLYN_CLASS_DIRECTORY);
        $resolveConstant('CATLYN_SYSTEM_TEMP_DIRECTORY', CATLYN_PRIVATE_VAR . '/tmp');

        // configure PHP's error logging
        $resolveConstant('CATLYN_KERNEL_CLASS', '\App\Kernel');
    }

    public static function kernel(): Kernel|\App\Kernel|KernelInterface
    {
        $environment = Config::getEnvironment();

        $debug = (bool) ($_SERVER['APP_DEBUG'] ?? false);
        if ($debug) {
            umask(0000);
            Debug::enable();
        }

        if (defined('CATLYN_KERNEL_CLASS')) {
            $kernelClass = CATLYN_KERNEL_CLASS;
        } else {
            $kernelClass = '\App\Kernel';
        }

        if (!class_exists($kernelClass)) {
            throw new InvalidArgumentException(sprintf('Defined Kernel Class %s not found', $kernelClass));
        }

        if (!is_subclass_of($kernelClass, Kernel::class)) {
            throw new InvalidArgumentException(sprintf('Defined Kernel Class %s needs to extend the \Catlyn\Kernel Class', $kernelClass));
        }

        $kernel = new $kernelClass($environment, $debug);
        Catlyn::setKernel($kernel);
        $kernel->boot();

        $conf = Config::getSystemConfiguration();

        if ($conf['general']['timezone']) {
            date_default_timezone_set($conf['general']['timezone']);
        }

        return $kernel;
    }
}
