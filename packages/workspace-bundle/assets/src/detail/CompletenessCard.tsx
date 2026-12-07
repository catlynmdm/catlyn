import type { DetailPayload, ObjectCompleteness } from '../api/types';
import { useI18n } from '../i18n';
import { scoreTone } from '../components/CompletenessRing';
import { LocaleLabel } from '../components/Flag';

interface Props {
  data: ObjectCompleteness;
  payload: DetailPayload;
  channel: string;
  locale: string;
  onPick: (channel: string, locale: string) => void;
  onJump: (field: string) => void;
}

/** Channel × locale matrix and the required fields still missing for the current pair. */
export function CompletenessCard({ data, payload, channel, locale, onPick, onJump }: Props) {
  const { t } = useI18n();
  const locales = [...new Set(data.channels.flatMap((c) => c.activeLocales))];
  const score = (c: string, l: string) => data.scores.find((s) => s.channel === c && s.locale === l);
  const current = score(channel, locale);
  const channelName = data.channels.find((c) => c.code === channel)?.name ?? channel;

  return (
    <section id="section-_completeness" className="detail-section" aria-labelledby="h-_completeness">
      <header className="section-head">
        <h2 id="h-_completeness">{t('completeness.title')}</h2>
      </header>
      <div className="table-scroll">
        <table className="matrix">
          <thead>
            <tr>
              <th />
              {locales.map((l) => (
                <th key={l}><LocaleLabel locale={l} /></th>
              ))}
            </tr>
          </thead>
          <tbody>
            {data.channels.map((c) => (
              <tr key={c.code}>
                <th scope="row">{c.name}</th>
                {locales.map((l) => {
                  const s = c.activeLocales.includes(l) ? score(c.code, l) : undefined;
                  const active = c.code === channel && l === locale;
                  return (
                    <td key={l}>
                      {s ? (
                        <button type="button" className={`score score-${scoreTone(s.score)}${active ? ' is-active' : ''}`} onClick={() => onPick(c.code, l)}>
                          {s.score}%
                        </button>
                      ) : (
                        <span className="muted">—</span>
                      )}
                    </td>
                  );
                })}
              </tr>
            ))}
          </tbody>
        </table>
      </div>
      <h3 className="subhead">{t('completeness.missing', { channel: channelName, locale: locale.toUpperCase() })}</h3>
      {!current ? (
        <p className="muted">{t('completeness.noRule')}</p>
      ) : current.missing.length === 0 ? (
        <p className="ok-text">{t('completeness.allFilled')}</p>
      ) : (
        <div className="chips chips-wrap">
          {current.missing.map((f) => (
            <button key={f} type="button" className="chip chip-link" onClick={() => onJump(f)}>
              {payload.fields[f]?.title ?? f}
            </button>
          ))}
        </div>
      )}
    </section>
  );
}
