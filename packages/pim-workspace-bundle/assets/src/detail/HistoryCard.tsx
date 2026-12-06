import { useEffect, useState } from 'react';
import type { DetailPayload, WorkflowInfo } from '../api/types';
import { useVersionDiff, useVersions } from '../api/hooks';
import { useI18n } from '../i18n';
import { getFieldTypeUi, resolveFieldUi, Empty } from '../fields/registry';

interface Props {
  payload: DetailPayload;
  workflows: WorkflowInfo[];
  locale: string;
}

/** Workflow stepper, Pimcore versions and a field diff between two of them. */
export function HistoryCard({ payload, workflows, locale }: Props) {
  const i18n = useI18n();
  const { t } = i18n;
  const id = payload.object.id!;
  const canVersions = payload.permissions.versions;
  const versions = useVersions(id, canVersions);
  const list = versions.data?.versions ?? [];
  const [from, setFrom] = useState<number | null>(null);
  const [to, setTo] = useState<number | null>(null);

  // default: what the last save changed
  useEffect(() => {
    if (list.length >= 2 && from === null) {
      setFrom(list[1].id);
      setTo(list[0].id);
    }
  }, [list, from]);
  const diff = useVersionDiff(id, from, to, locale);

  const show = (field: string, value: unknown) => {
    const f = payload.fields[field];
    if (!f) return String(value ?? '');
    if (value === null || value === undefined || value === '' || (Array.isArray(value) && !value.length)) return <Empty i18n={i18n} />;
    const ui = getFieldTypeUi(f.type);
    return ui?.view ? ui.view({ value, field: f, i18n, className: payload.object.className, locale }) : resolveFieldUi(f).cell({ value, field: f, i18n });
  };

  return (
    <section id="section-_history" className="detail-section" aria-labelledby="h-_history">
      <header className="section-head">
        <h2 id="h-_history">{t('history.title')}</h2>
      </header>

      {workflows.map((w) => {
        const activeIndex = w.places.findIndex((p) => p.active);
        return (
          <div key={w.name} className="stepper-wrap">
            <div className="muted small">{w.label}</div>
            <ol className="stepper">
              {w.places.map((p, i) => (
                <li key={p.place} className={p.active ? 'is-active' : i < activeIndex ? 'is-done' : undefined}>
                  <span className="step-dot" style={p.active && p.color ? { background: p.color, borderColor: p.color } : undefined} />
                  <span className="step-label">{p.label}</span>
                </li>
              ))}
            </ol>
          </div>
        );
      })}

      {!canVersions ? (
        <p className="muted">{t('history.noPermission')}</p>
      ) : (
        <div className="history">
          <div className="table-scroll history-list">
            <table className="cfg-table">
              <thead>
                <tr>
                  <th title={t('history.from')}>A</th>
                  <th title={t('history.to')}>B</th>
                  <th>{t('history.version')}</th>
                  <th>{t('history.when')}</th>
                  <th>{t('history.who')}</th>
                  <th>{t('history.note')}</th>
                </tr>
              </thead>
              <tbody>
                {list.map((v) => (
                  <tr key={v.id}>
                    <td>
                      <input type="radio" name="vfrom" aria-label={`${t('history.from')} ${v.versionCount}`} checked={from === v.id} onChange={() => setFrom(v.id)} />
                    </td>
                    <td>
                      <input type="radio" name="vto" aria-label={`${t('history.to')} ${v.versionCount}`} checked={to === v.id} onChange={() => setTo(v.id)} />
                    </td>
                    <td className="mono">
                      {v.versionCount}
                      {v.public && <span className="pill pill-on pill-xs">{t('history.published')}</span>}
                      {v.autoSave && <span className="pill pill-xs">{t('history.autosave')}</span>}
                    </td>
                    <td title={new Date(v.date * 1000).toLocaleString()}>{i18n.relative(new Date(v.date * 1000).toISOString())}</td>
                    <td>{v.user ?? '—'}</td>
                    <td className="muted">{v.note ?? ''}</td>
                  </tr>
                ))}
                {versions.data && !list.length && (
                  <tr>
                    <td colSpan={6} className="muted">
                      {t('history.none')}
                    </td>
                  </tr>
                )}
              </tbody>
            </table>
          </div>

          {from && (
            <div className="diff">
              <h3 className="subhead">{t('history.changes')}</h3>
              {diff.isLoading ? (
                <div className="skeleton-row" />
              ) : diff.isError ? (
                <div className="form-error">{diff.error.message}</div>
              ) : !diff.data?.length ? (
                <p className="muted">{t('history.noChanges')}</p>
              ) : (
                <table className="cfg-table diff-table">
                  <thead>
                    <tr>
                      <th>{t('settings.field')}</th>
                      <th>{t('history.before')}</th>
                      <th>{t('history.after')}</th>
                    </tr>
                  </thead>
                  <tbody>
                    {diff.data.map((c) => (
                      <tr key={`${c.field}-${c.locale}`}>
                        <td>
                          <strong>{payload.fields[c.field]?.title ?? c.field}</strong>
                          {c.locale && <span className="badge badge-locale">{c.locale.toUpperCase()}</span>}
                        </td>
                        <td className="diff-old">{show(c.field, c.from)}</td>
                        <td className="diff-new">{show(c.field, c.to)}</td>
                      </tr>
                    ))}
                  </tbody>
                </table>
              )}
            </div>
          )}
        </div>
      )}
    </section>
  );
}
