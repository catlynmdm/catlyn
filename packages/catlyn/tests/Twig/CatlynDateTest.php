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

namespace Catlyn\Tests\Twig;

use Carbon\Carbon;
use Catlyn;
use Catlyn\Templating\TwigDefaultDelegatingEngine;
use Catlyn\Tests\Support\Test\TestCase;
use Twig\Loader\ArrayLoader;

class CatlynDateTest extends TestCase
{
    private TwigDefaultDelegatingEngine $engine;

    protected function setUp(): void
    {
        parent::setUp();

        /** @var TwigDefaultDelegatingEngine $templatingEngine */
        $templatingEngine = Catlyn::getContainer()->get('catlyn.templating.engine.delegating');

        $this->engine = $templatingEngine;
    }

    public function testCatlynDateOutputFormat(): void
    {
        $backupLocale = setlocale(LC_TIME, '0');
        setlocale(LC_TIME, 'en_US.UTF-8');

        $this->engine->getTwigEnvironment()->setLoader(new ArrayLoader([
            'twig' => <<<TWIG
            {{ catlyn_date("myDate", {
                "format": "d.m.Y",
                "outputFormat": "%A, %B %e, %Y %I:%M"
            }) }}
            TWIG,
        ]));
        $snippet = new Catlyn\Model\Document\Snippet();
        $date = (new Catlyn\Model\Document\Editable\Date())
            ->setName('myDate')
            ->setDataFromResource(1733954969)
        ;
        $snippet->setEditable($date);

        $result = $this->engine->render(
            'twig',
            [
                'document' => $snippet,
            ]
        );

        $this->assertEquals('Wednesday, December 11, 2024 10:09', $result);

        setlocale(LC_TIME, $backupLocale);
    }

    public function testCatlynDateOutputIsoFormat(): void
    {
        $backupCarbonLocale = Carbon::getLocale();
        Carbon::setLocale('de_DE.utf8');

        $this->engine->getTwigEnvironment()->setLoader(new ArrayLoader([
            'twig' => <<<TWIG
            {{ catlyn_date("myDate", {
                "format": "d.m.Y",
                "outputIsoFormat": "dddd, MMMM D, YYYY h:mm"
            }) }}
            TWIG,
        ]));
        $snippet = new Catlyn\Model\Document\Snippet();
        $date = (new Catlyn\Model\Document\Editable\Date())
            ->setName('myDate')
            ->setDataFromResource(1733954969)
        ;
        $snippet->setEditable($date);

        $result = $this->engine->render(
            'twig',
            [
                'document' => $snippet,
            ]
        );

        $this->assertEquals('Mittwoch, Dezember 11, 2024 10:09', $result);

        Carbon::setLocale($backupCarbonLocale);
    }
}
