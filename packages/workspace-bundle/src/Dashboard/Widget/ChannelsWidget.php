<?php

declare(strict_types=1);

namespace Vezo\CatlynWorkspaceBundle\Dashboard\Widget;

use Vezo\CatlynWorkspaceBundle\Completeness\ChannelRepository;
use Vezo\CatlynWorkspaceBundle\Completeness\CompletenessStore;
use Vezo\CatlynWorkspaceBundle\Dashboard\AbstractWidget;
use Vezo\CatlynWorkspaceBundle\Dashboard\WidgetContext;

/** Per output channel: how many objects of the class are complete, and the average score. */
class ChannelsWidget extends AbstractWidget
{
    public function __construct(private ChannelRepository $channels)
    {
    }

    public function name(): string
    {
        return 'channels';
    }

    public function describe(): array
    {
        return ['size' => 1, 'class' => true, 'options' => []];
    }

    public function data(WidgetContext $context): array
    {
        $this->requireClass($context);
        $total = (int) $this->objects($context, false)->select('COUNT(*)')->fetchOne();
        $rows = $this->objects($context, false)
            ->select('c.channel', 'AVG(c.score) AS avg', 'COALESCE(SUM(c.score >= 100), 0) AS ready', 'COUNT(c.score) AS scored')
            ->innerJoin('o', CompletenessStore::TABLE, 'c', 'c.object_id = o.id AND c.locale = :loc')
            ->setParameter('loc', $context->locale)
            ->groupBy('c.channel')
            ->fetchAllAssociativeIndexed();

        $channels = [];
        foreach ($this->channels->all() as $channel) {
            $row = $rows[$channel['code']] ?? null;
            $channels[] = [
                'code' => $channel['code'],
                'name' => $channel['name'],
                // a channel that does not publish this language has nothing to score
                'active' => in_array($context->locale, $channel['activeLocales'], true),
                'average' => $row && (int) $row['scored'] ? (int) round((float) $row['avg']) : null,
                'ready' => $row ? (int) $row['ready'] : 0,
                'scored' => $row ? (int) $row['scored'] : 0,
            ];
        }

        return ['channels' => $channels, 'total' => $total];
    }
}
