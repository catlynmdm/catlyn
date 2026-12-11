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

use Catlyn;
use Catlyn\Mail;
use Catlyn\Model\Asset;
use Catlyn\Model\DataObject;
use Catlyn\Model\DataObject\ClassDefinition\Layout\Text;
use Catlyn\Model\User;
use Catlyn\Templating\TwigDefaultDelegatingEngine;
use Catlyn\Tests\Support\Test\TestCase;
use Catlyn\Twig\Sandbox\SandboxRenderer;
use Catlyn\Twig\Sandbox\SecurityPolicy;
use LogicException;
use Twig\Error\Error as TwigError;
use Twig\Extension\SandboxExtension;
use Twig\Sandbox\SecurityError;
use Twig\Sandbox\SecurityNotAllowedFunctionError;
use Twig\Sandbox\SecurityNotAllowedMethodError;
use Twig\Sandbox\SecurityNotAllowedPropertyError;
use Twig\Sandbox\SecurityNotAllowedTestError;

/**
 * User-written Twig (email subject/body, Text layout) is rendered in a dedicated sandbox with an allow-list policy.
 */
class SandboxRendererTest extends TestCase
{
    private function renderer(): SandboxRenderer
    {
        return Catlyn::getContainer()->get(SandboxRenderer::class);
    }

    private function folder(): DataObject\Folder
    {
        $folder = new DataObject\Folder();
        $folder->setKey('sandbox-folder');

        return $folder;
    }

    public function testRendersVariablesWithHtmlEscaping(): void
    {
        $this->assertSame('Hi &lt;b&gt;', $this->renderer()->render('Hi {{ name }}', ['name' => '<b>']));
        $this->assertSame('Hi <b>', $this->renderer()->render('Hi {{ name }}', ['name' => '<b>'], false));
        $this->assertSame('x', $this->renderer()->render('{% set a = "x" %}{{ a|default("y") }}'));
    }

    public function testDataObjectGettersAreAllowed(): void
    {
        $this->assertSame('sandbox-folder sandbox-folder', $this->renderer()->render('{{ object.getKey() }} {{ object.key }}', ['object' => $this->folder()]));
    }

    /**
     * @return array<string, array{string}>
     */
    public static function deniedObjectCalls(): array
    {
        return [
            'setter' => ['{{ object.setKey("x") }}'],
            'save' => ['{{ object.save() }}'],
            'delete' => ['{{ object.delete() }}'],
            'dao' => ['{{ object.getDao() }}'],
            'static finder' => ['{{ object.getById(1) }}'],
            'magic call' => ['{{ object.getByPathMagic("/") }}'],
        ];
    }

    /**
     * @dataProvider deniedObjectCalls
     */
    public function testDataObjectWriteAndStaticMethodsAreDenied(string $template): void
    {
        $this->expectException(SecurityError::class);

        $this->renderer()->render($template, ['object' => $this->folder()]);
    }

    public function testMethodsOfOtherObjectsAreDenied(): void
    {
        $user = new User();
        $user->setPassword('secret-hash');

        $this->expectException(SecurityNotAllowedMethodError::class);

        $this->renderer()->render('{{ user.getPassword() }}', ['user' => $user]);
    }

    public function testPropertiesAreDenied(): void
    {
        $object = new \stdClass();
        $object->secret = 'x';

        $this->expectException(SecurityNotAllowedPropertyError::class);

        $this->renderer()->render('{{ object.secret }}', ['object' => $object]);
    }

    public function testAssetGettersAreLimited(): void
    {
        $asset = new Asset\Document();
        $asset->setFilename('file.pdf');

        $this->assertSame('file.pdf', $this->renderer()->render('{{ asset.filename }}', ['asset' => $asset]));

        $this->expectException(SecurityNotAllowedMethodError::class);
        $this->renderer()->render('{{ asset.getData() }}', ['asset' => $asset]);
    }

    public function testCatlynFunctionsNeedToBeAllowed(): void
    {
        // functions outside the allow-list do not even exist in the sandbox environment
        $this->expectException(TwigError::class);

        $this->renderer()->render('{{ catlyn_asset(1) }}');
    }

    public function testCoreFunctionsNeedToBeAllowed(): void
    {
        $this->expectException(SecurityNotAllowedFunctionError::class);

        $this->renderer()->render('{{ include("x") }}');
    }

    public function testTestsNeedToBeAllowed(): void
    {
        $this->assertSame('yes', $this->renderer()->render('{{ a is defined ? "yes" : "no" }}', ['a' => 1]));

        $this->expectException(SecurityNotAllowedTestError::class);
        $this->renderer()->render('{{ a is constant("PHP_VERSION") ? "y" : "n" }}', ['a' => 1]);
    }

    public function testGlobalsOfTheMainEnvironmentAreNotAvailable(): void
    {
        $this->assertSame('', $this->renderer()->render('{{ app is defined ? "app" : "" }}'));
    }

    public function testConfiguredMethodsAreAllowed(): void
    {
        $policy = new SecurityPolicy([], [], [], [], [User::class => ['getName']], [\stdClass::class => 'visible']);
        $user = new User();

        $policy->checkMethodAllowed($user, 'getName');
        $policy->checkPropertyAllowed(new \stdClass(), 'visible');

        $this->expectException(SecurityNotAllowedMethodError::class);
        $policy->checkMethodAllowed($user, 'getPassword');
    }

    public function testMainEnvironmentIsNeverSandboxed(): void
    {
        /** @var TwigDefaultDelegatingEngine $engine */
        $engine = Catlyn::getContainer()->get('catlyn.templating.engine.delegating');

        $this->assertFalse($engine->getTwigEnvironment()->hasExtension(SandboxExtension::class));

        $this->expectException(LogicException::class);
        $engine->getTwigEnvironment(true);
    }

    public function testMailSubjectAndBodyAreSandboxed(): void
    {
        $mail = new Mail();
        $mail->subject('Hello {{ name }}');
        $mail->html('<p>Hello {{ name }}</p>');
        $mail->setParams(['name' => '<b>Jane</b>']);

        $this->assertSame('Hello <b>Jane</b>', $mail->getSubjectRendered());
        $this->assertStringContainsString('Hello &lt;b&gt;Jane&lt;/b&gt;', (string) $mail->getBodyHtmlRendered());

        $mail->subject('{{ catlyn_user(1) }}');
        $this->expectException(\Exception::class);
        $mail->getSubjectRendered();
    }

    public function testTextLayoutIsSandboxed(): void
    {
        $layout = new Text();
        $layout->setName('info');
        $layout->html = 'Field {{ fieldname }}';
        $layout->enrichLayoutDefinition(null);
        $this->assertSame('Field info', $layout->html);

        $layout->html = '{{ layout.setName("x") }}';
        $layout->enrichLayoutDefinition(null);
        $this->assertStringContainsString('Failed rendering the template', $layout->html);

        $layout->html = '{{ catlyn_user(1) }}';
        $layout->enrichLayoutDefinition(null);
        $this->assertStringContainsString('Failed rendering the template', $layout->html);
    }
}
