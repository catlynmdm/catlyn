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

namespace Catlyn\Image;

use Exception;
use Gotenberg\Gotenberg as GotenbergAPI;
use HeadlessChromium\BrowserFactory;
use HeadlessChromium\Communication\Connection;
use HeadlessChromium\Communication\Message;
use Catlyn\Config;
use Catlyn\Helper\GotenbergHelper;
use Catlyn\Logger;
use Catlyn\Tool\Console;
use Throwable;

/**
 * @internal
 */
class HtmlToImage
{
    private static ?string $supportedAdapter = null;

    public static function isSupported(): bool
    {
        return (bool) self::getSupportedAdapter();
    }

    private static function getSupportedAdapter(): string
    {
        if (self::$supportedAdapter !== null) {
            return self::$supportedAdapter;
        }

        self::$supportedAdapter = '';

        if (GotenbergHelper::isAvailable()) {
            /** @var GotenbergAPI|object $chrome */
            $chrome = GotenbergAPI::chromium(Config::getSystemConfiguration('gotenberg')['base_url']);
            if (method_exists($chrome, 'screenshot')) {
                // only v2 of Gotenberg lib is supported
                self::$supportedAdapter = 'gotenberg';
            }
        }

        if (!self::$supportedAdapter && class_exists(BrowserFactory::class)) {
            $chromiumUri = \Catlyn\Config::getSystemConfiguration('chromium')['uri'];
            if (!empty($chromiumUri)) {
                try {
                    if ((new Connection($chromiumUri))->connect()) {
                        self::$supportedAdapter = 'chromium';
                    }
                } catch (Exception $e) {
                    Logger::debug((string) $e);
                    // nothing to do
                }
            }

            if (self::getChromiumBinary()) {
                self::$supportedAdapter = 'chromium';
            }
        }

        return self::$supportedAdapter;
    }

    public static function getChromiumBinary(): ?string
    {
        foreach (['chromium', 'chrome'] as $app) {
            $chromium = Console::getExecutable($app);
            if ($chromium) {
                return $chromium;
            }
        }

        return null;
    }

    /**
     * @throws Exception
     */
    public static function convert(string $url, string $outputFile, ?string $sessionName = null, ?string $sessionId = null, string $windowSize = '1280,1024'): bool
    {
        $adapter = self::getSupportedAdapter();
        if ($adapter === 'gotenberg') {
            return self::convertGotenberg(...func_get_args());
        } elseif ($adapter === 'chromium') {
            return self::convertChromium(...func_get_args());
        }

        return false;
    }

    public static function convertGotenberg(string $url, string $outputFile, ?string $sessionName = null, ?string $sessionId = null, string $windowSize = '1280,1024'): bool
    {
        try {
            /** @var GotenbergAPI|object $request */
            $request = GotenbergAPI::chromium(Config::getSystemConfiguration('gotenberg')['base_url']);
            if (method_exists($request, 'screenshot')) {
                $sizes = explode(',', $windowSize);
                $urlResponse = $request->screenshot()
                    ->width((int) $sizes[0])
                    ->height((int) $sizes[1])
                    ->png()
                    ->url($url);

                $file = GotenbergAPI::save($urlResponse, CATLYN_SYSTEM_TEMP_DIRECTORY);

                return rename(CATLYN_SYSTEM_TEMP_DIRECTORY . '/' . $file, $outputFile);
            }

        } catch (Exception $e) {
            // nothing to do
        }

        return false;
    }

    /**
     * @throws Exception
     */
    public static function convertChromium(string $url, string $outputFile, ?string $sessionName = null, ?string $sessionId = null, string $windowSize = '1280,1024'): bool
    {
        trigger_deprecation('catlyn/catlyn', '11.2.0', 'Chromium service is deprecated and will be removed in Catlyn 12. Use Gotenberg instead.');

        $chromiumUri = \Catlyn\Config::getSystemConfiguration('chromium')['uri'];
        if (!empty($chromiumUri)) {
            try {
                $browser = BrowserFactory::connectToBrowser($chromiumUri);
            } catch (Exception $e) {
                Logger::debug((string) $e);

                return false;
            }
        } else {
            $binary = self::getChromiumBinary();
            if (!$binary) {
                return false;
            }
            $browserFactory = new BrowserFactory($binary);
            $browser = $browserFactory->createBrowser([
                'noSandbox' => file_exists('/.dockerenv'),
                'startupTimeout' => 120,
                'windowSize' => explode(',', $windowSize),
            ]);
        }

        $headers = [];
        if (null !== $sessionId && null !== $sessionName) {
            $headers['Cookie'] = $sessionName . '=' . $sessionId;
        }

        $page = $browser->createPage();

        try {

            if (!empty($headers)) {
                $page->getSession()->sendMessageSync(new Message(
                    'Network.setExtraHTTPHeaders',
                    ['headers' => $headers]
                ));
            }

            $page->navigate($url)->waitForNavigation();

            $page->screenshot([
                'captureBeyondViewport' => true,
                'clip' => $page->getFullPageClip(),
            ])->saveToFile($outputFile);
        } catch (Throwable $e) {
            Logger::debug('Could not create image from url ' . $url . ': ' . $e);

            return false;
        } finally {
            $page->close();
        }

        return true;
    }
}
