import { useWidgetData } from '../../api/hooks';
import { useI18n } from '../../i18n';
import { scoreTone } from '../../components/CompletenessRing';
import type { WidgetProps } from '../registry';
import { WidgetState } from './common';

interface Data {
  total: number;
  channels: { code: string; name: string; active: boolean; average: number | null; ready: number; scored: number }[];
}

/** One row per output channel: complete objects out of all, with the average score as a bar. */
export function ChannelsWidget({ widget, locale, channel }: WidgetProps) {
  const { t, number } = useI18n();
  const query = useWidgetData<Data>(widget, locale, channel);

  return (
    <WidgetState query={query}>
      {(data) =>
        data.channels.length ? (
          <ul className="channels">
            {data.channels.map((c) => (
              <li key={c.code}>
                <div className="channels-top">
                  <span className="channels-name">{c.name}</span>
                  {c.average !== null ? (
                    <span className="channels-value">{number(c.average / 100, { style: 'percent' })}</span>
                  ) : (
                    <span className="muted">{t(c.active ? 'dashboard.channels.unscored' : 'dashboard.channels.inactive', { locale: locale.toUpperCase() })}</span>
                  )}
                </div>
                {c.average !== null && (
                  <>
                    <div className={`channels-bar tone-${scoreTone(c.average)}`} aria-hidden>
                      <span style={{ width: `${c.average}%` }} />
                    </div>
                    <div className="muted channels-sub">{t('dashboard.channels.ready', { ready: number(c.ready), total: number(data.total) })}</div>
                  </>
                )}
              </li>
            ))}
          </ul>
        ) : (
          <p className="muted">{t('dashboard.channels.none')}</p>
        )
      }
    </WidgetState>
  );
}
