import { useWidgetData } from '../../api/hooks';
import { useI18n } from '../../i18n';
import type { WidgetProps } from '../registry';
import { WidgetState } from './common';

interface Tile {
  key: 'objects' | 'published' | 'categories' | 'users';
  value: number;
  new?: number;
  of?: number;
  field?: string;
}

export function TotalsWidget({ widget, locale, channel }: WidgetProps) {
  const { t, number } = useI18n();
  const query = useWidgetData<{ tiles: Tile[] }>(widget, locale, channel);

  return (
    <WidgetState query={query}>
      {(data) => (
        <div className="stat-row">
          {data.tiles.map((tile) => (
            <div key={tile.key} className="stat">
              <div className="stat-label">{t(`dashboard.totals.${tile.key}`)}</div>
              <div className="stat-value">{number(tile.value)}</div>
              <div className="stat-sub muted">
                {tile.key === 'objects' && t('dashboard.totals.new', { count: number(tile.new ?? 0) })}
                {tile.key === 'published' &&
                  t('dashboard.totals.share', { percent: number(tile.of ? tile.value / tile.of : 0, { style: 'percent' }) })}
                {tile.key === 'categories' && t('dashboard.totals.via', { field: tile.field ?? '' })}
                {tile.key === 'users' && t('dashboard.totals.active')}
              </div>
            </div>
          ))}
        </div>
      )}
    </WidgetState>
  );
}
