<?php

declare(strict_types=1);

namespace Vezo\CatlynWorkspaceBundle\Tests\Unit\DependencyInjection;

use PHPUnit\Framework\TestCase;
use Symfony\Bundle\SecurityBundle\DependencyInjection\SecurityExtension;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Vezo\CatlynWorkspaceBundle\DependencyInjection\CatlynWorkspaceExtension;

final class CatlynWorkspaceExtensionTest extends TestCase
{
    public function testAddsItsFirewallWhenTheProjectHasNone(): void
    {
        $container = new ContainerBuilder();
        $container->registerExtension(new SecurityExtension());
        $container->loadFromExtension('security', ['firewalls' => ['dev' => ['pattern' => '^/_profiler', 'security' => false]]]);

        (new CatlynWorkspaceExtension())->prepend($container);

        $firewalls = array_merge(...array_map(fn (array $c) => $c['firewalls'] ?? [], $container->getExtensionConfig('security')));
        self::assertSame('%catlyn_workspace.firewall_settings%', $firewalls['catlyn_workspace']);
        self::assertArrayHasKey('dev', $firewalls);
    }

    public function testKeepsTheFirewallTheProjectConfigured(): void
    {
        $container = new ContainerBuilder();
        $container->registerExtension(new SecurityExtension());
        $container->loadFromExtension('security', ['firewalls' => ['catlyn_workspace' => ['pattern' => '^/custom']]]);

        (new CatlynWorkspaceExtension())->prepend($container);

        $configs = $container->getExtensionConfig('security');
        self::assertCount(1, $configs);
        self::assertSame(['pattern' => '^/custom'], $configs[0]['firewalls']['catlyn_workspace']);
    }
}
