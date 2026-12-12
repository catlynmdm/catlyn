<?php

declare(strict_types=1);

namespace Vezo\CatlynWorkspaceBundle\Menu;

use Catlyn\Model\User;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;
use Vezo\CatlynWorkspaceBundle\Apps\AppManager;
use Vezo\CatlynWorkspaceBundle\Security\Permissions;

/** Collects the entries of all providers and drops what the user may not open. */
class MenuBuilder
{
    public const SECTIONS = ['overview', 'products', 'reports', 'integrations', 'apps', 'administration', 'configuration'];

    /**
     * @param iterable<MenuProviderInterface> $providers
     * @param list<array{id: string, label: string, items: list<string>}> $customSections from catlyn_workspace.menu_sections
     */
    public function __construct(
        #[AutowireIterator('catlyn_workspace.menu_provider')]
        private iterable $providers,
        #[Autowire('%catlyn_workspace.menu_sections%')]
        private array $customSections = [],
        private ?AppManager $apps = null,
    ) {
    }

    /** @return list<array{id: string, label?: string, items: list<array>}> */
    public function build(User $user): array
    {
        // entry id => configured section, so a project can regroup entries of any provider
        $moveTo = [];
        $labels = [];
        foreach ($this->customSections as $section) {
            $labels[$section['id']] = $section['label'];
            foreach ($section['items'] as $itemId) {
                $moveTo[$itemId] ??= $section['id'];
            }
        }

        $bySection = [];
        $shown = [];
        foreach ($this->providers as $provider) {
            // entries of a marketplace app go under Apps, with the app's icon, and vanish when it is off
            $app = $this->apps?->ownerOf($provider::class);
            if ($app && !$this->apps->isEnabled($app['id'])) {
                continue;
            }
            foreach ($provider->items($user) as $item) {
                if ($item->permission !== null && !$user->isAllowed($item->permission)) {
                    continue;
                }
                if ($app) {
                    $shown[$app['id']] = true;
                    $item = new MenuItem($item->id, 'apps', $item->label, $item->path, $item->href, $app['icon'] ?? $item->icon, null, 100, $item->count);
                }
                $bySection[$moveTo[$item->id] ?? $item->section][$item->id] = $item;
            }
        }
        foreach ($this->apps?->all() ?? [] as $app) {
            // an installed app that brings no entry of its own gets one from the catalogue
            $open = $app['path'] || $app['href'];
            $allowed = $app['permission'] === null || $user->isAllowed($app['permission']);
            if ($app['enabled'] && $open && $allowed && !isset($shown[$app['id']])) {
                $item = new MenuItem('app:' . $app['id'], 'apps', $app['name'], $app['path'], $app['path'] ? null : $app['href'], $app['icon']);
                $bySection[$moveTo[$item->id] ?? 'apps'][$item->id] = $item;
            }
        }
        if ($this->apps && $user->isAllowed(Permissions::MANAGE_SETTINGS)) {
            $item = new MenuItem('marketplace', 'apps', 'nav.marketplace', path: '/apps', icon: 'marketplace', order: 1000);
            $bySection[$moveTo[$item->id] ?? 'apps'][$item->id] = $item;
        }

        // overview, the configured sections, the other known ones, then any a bundle made up
        $known = array_merge(['overview'], array_keys($labels), array_slice(self::SECTIONS, 1));
        $order = array_flip(array_values(array_unique($known)));
        uksort($bySection, static fn ($a, $b) => ($order[$a] ?? 99) <=> ($order[$b] ?? 99) ?: strcmp((string) $a, (string) $b));

        $sections = [];
        foreach ($bySection as $id => $items) {
            usort($items, static fn (MenuItem $a, MenuItem $b) => [$a->order, $a->label] <=> [$b->order, $b->label]);
            $section = ['id' => (string) $id];
            if (isset($labels[$id])) {
                $section['label'] = $labels[$id];
            }
            $section['items'] = array_map(static fn (MenuItem $i) => $i->toArray(), $items);
            $sections[] = $section;
        }

        return $sections;
    }
}
