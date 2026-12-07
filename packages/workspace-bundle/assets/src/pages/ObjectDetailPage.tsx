import { useEffect, useMemo, useRef, useState, type ReactNode } from 'react';
import { Link, useNavigate, useParams, useSearchParams } from 'react-router';
import * as Popover from '@radix-ui/react-popover';
import { useChannels, useClassSchema, useCreateObject, useFolders, useNewObject, useObject, useObjectCompleteness, useSaveObject, useWorkflow } from '../api/hooks';
import type { DetailPayload, DetailSectionConfig } from '../api/types';
import { ApiError } from '../api/client';
import { bootstrap } from '../bootstrap';
import { useI18n } from '../i18n';
import { useChannelParam, useDataLocale } from '../useDataLocale';
import { CompletenessRing } from '../components/CompletenessRing';
import { WorkflowMenu } from '../detail/WorkflowMenu';
import { CompletenessCard } from '../detail/CompletenessCard';
import { HistoryCard } from '../detail/HistoryCard';
import { ErrorState } from '../components/States';
import { buildSections, type Section, type SectionItem } from '../detail/sections';
import { FieldRow, fieldIsEmpty } from '../detail/FieldRow';
import { detailExtensions } from '../detail/extensions';
import { sanitizeHtml } from '../fields/sanitize';

export type DetailMode = 'view' | 'edit' | 'create';

type Values = Record<string, unknown>;

function errorsOf(err: unknown): Record<string, string> {
  if (err instanceof ApiError && err.status === 422) {
    const body = err.body as { errors?: Record<string, string> } | undefined;
    return body?.errors ?? { _: err.message };
  }
  return { _: err instanceof Error ? err.message : String(err) };
}

/**
 * Detail, edit and create page for any class. Sections come from the class layout
 * (or the custom layout the user picked), fields render through the field registry.
 */
export function ObjectDetailPage({ mode }: { mode: DetailMode }) {
  const { className = '', id } = useParams();
  const objectId = mode === 'create' ? undefined : Number(id);
  const [params, setParams] = useSearchParams();
  const [locale, setLocale] = useDataLocale();
  const layout = params.get('layout');
  const parentParam = Number(params.get('parentId')) || undefined;

  const schemaQuery = useClassSchema(className);
  const existing = useObject(objectId, { locale, layout });
  const blank = useNewObject(mode === 'create' ? className : undefined, { locale, layout, parentId: parentParam });
  const query = mode === 'create' ? blank : existing;
  const payload = query.data;

  const { t } = useI18n();
  if (query.isError) {
    const err = query.error;
    return (
      <div className="page">
        <ErrorState message={err instanceof ApiError && err.status === 404 ? t('detail.notFound') : err.message} onRetry={() => query.refetch()} />
      </div>
    );
  }
  if (!payload || !schemaQuery.data) {
    return <div className="page detail-page"><div className="skeleton-row" style={{ height: 72 }} /><div className="skeleton-row" style={{ height: 320 }} /></div>;
  }
  return (
    <DetailView
      key={`${mode}-${objectId ?? 'new'}`}
      mode={mode}
      className={className}
      payload={payload}
      sectionConfig={schemaQuery.data.config.detail?.sections ?? []}
      classTitle={schemaQuery.data.schema.class.title}
      locale={locale}
      setLocale={setLocale}
      setLayout={(l) =>
        setParams((prev) => {
          const p = new URLSearchParams(prev);
          if (l === '0') p.delete('layout');
          else p.set('layout', l);
          return p;
        })
      }
      refresh={() => query.refetch()}
      stale={query.isFetching && query.isPlaceholderData}
    />
  );
}

interface ViewProps {
  mode: DetailMode;
  className: string;
  payload: DetailPayload;
  sectionConfig: DetailSectionConfig[];
  classTitle: string;
  locale: string;
  setLocale: (l: string) => void;
  setLayout: (l: string) => void;
  refresh: () => void;
  stale: boolean;
}

function DetailView({ mode, className, payload, sectionConfig, classTitle, locale, setLocale, setLayout, refresh, stale }: ViewProps) {
  const i18n = useI18n();
  const { t } = i18n;
  const navigate = useNavigate();
  const [searchParams] = useSearchParams();
  const obj = payload.object;
  const editAll = mode !== 'view';

  const [drafts, setDrafts] = useState<Values>({});
  const [editing, setEditing] = useState<Set<string>>(new Set());
  const [errors, setErrors] = useState<Record<string, string>>({});
  const [conflict, setConflict] = useState(false);
  const [onlyEmpty, setOnlyEmpty] = useState(false);
  const [needle, setNeedle] = useState('');
  const [key, setKey] = useState('');
  const [parent, setParent] = useState(payload.parent ?? null);
  const [savingSection, setSavingSection] = useState<string | null>(null);

  const save = useSaveObject(obj.id ?? 0);
  const channels = useChannels();
  const [channelParam, setChannel] = useChannelParam();
  const channel = channelParam ?? channels.data?.[0]?.code ?? '';
  const completeness = useObjectCompleteness(mode === 'view' ? obj.id : null);
  const workflow = useWorkflow(mode === 'view' ? obj.id : null);
  const workflows = workflow.data ?? [];
  const currentScore = completeness.data?.scores.find((s) => s.channel === channel && s.locale === locale);
  const showCompleteness = mode === 'view' && !!completeness.data?.hasRules;
  const showHistory = mode === 'view' && !!obj.id && (workflows.length > 0 || payload.permissions.versions);
  const create = useCreateObject(className);
  const dirty = Object.keys(drafts).length > 0;

  // don't lose unsaved edits on reload or tab close
  useEffect(() => {
    if (!dirty) return;
    const warn = (e: BeforeUnloadEvent) => e.preventDefault();
    window.addEventListener('beforeunload', warn);
    return () => window.removeEventListener('beforeunload', warn);
  }, [dirty]);

  const sections = useMemo(() => buildSections(payload.layout, sectionConfig, classTitle), [payload.layout, sectionConfig, classTitle]);
  const valueOf = (name: string) => (name in drafts ? drafts[name] : payload.values[name]);
  const visible = (name: string) => {
    const f = payload.fields[name];
    if (!f || !f.access.view) return false;
    if (onlyEmpty && !fieldIsEmpty(f, valueOf(name))) return false;
    if (needle && !`${f.title} ${f.name}`.toLowerCase().includes(needle.toLowerCase())) return false;
    return true;
  };
  const stats = (s: Section) => {
    const shown = s.fields.filter((n) => payload.fields[n]?.access.view);
    return { total: shown.length, filled: shown.filter((n) => !fieldIsEmpty(payload.fields[n], valueOf(n))).length };
  };

  const jump = (name: string) => {
    setOnlyEmpty(false);
    setNeedle('');
    window.setTimeout(() => {
      const el = document.querySelector<HTMLElement>(`[data-field="${CSS.escape(name)}"]`);
      if (!el) return;
      el.scrollIntoView({ behavior: 'smooth', block: 'center' });
      el.classList.add('is-flash');
      window.setTimeout(() => el.classList.remove('is-flash'), 1600);
    }, 50);
  };

  const setValue = (name: string, value: unknown) => {
    setDrafts((d) => ({ ...d, [name]: value }));
    setErrors(({ [name]: _, ...rest }) => rest);
  };
  const leave = (to: string) => {
    if (!dirty || window.confirm(t('detail.discardConfirm'))) navigate(to);
  };
  const listUrl = `/classes/${className}?locale=${locale}`;
  const viewUrl = (oid: number | null) => `/classes/${className}/${oid}${searchParams.toString() ? `?${searchParams}` : ''}`;

  const pick = (names: string[]) => Object.fromEntries(Object.entries(drafts).filter(([n]) => names.includes(n)));

  const submit = async (values: Values, extra: { published?: boolean } = {}) => {
    setErrors({});
    try {
      const result = await save.mutateAsync({ values, locale, layout: payload.layoutId, modificationDate: obj.modificationDate, ...extra });
      setDrafts((d) => Object.fromEntries(Object.entries(d).filter(([n]) => !(n in values))));
      return result;
    } catch (e) {
      if (e instanceof ApiError && e.status === 409) setConflict(true);
      else setErrors(errorsOf(e));
      return null;
    }
  };

  const saveSection = async (s: Section) => {
    setSavingSection(s.id);
    const ok = await submit(pick(s.fields));
    setSavingSection(null);
    if (ok) setEditing((e) => new Set([...e].filter((x) => x !== s.id)));
  };
  const cancelSection = (s: Section) => {
    setDrafts((d) => Object.fromEntries(Object.entries(d).filter(([n]) => !s.fields.includes(n))));
    setErrors({});
    setEditing((e) => new Set([...e].filter((x) => x !== s.id)));
  };
  const saveAll = async () => {
    if (mode === 'create') {
      setErrors({});
      try {
        const created = await create.mutateAsync({ values: drafts, key, parentId: parent?.id ?? obj.parentId, locale, layout: payload.layoutId });
        setDrafts({});
        navigate(`/classes/${className}/${created.object.id}?locale=${locale}`, { replace: true });
      } catch (e) {
        setErrors(errorsOf(e));
      }
      return;
    }
    if (await submit(drafts)) navigate(viewUrl(obj.id), { replace: true });
  };

  const pending = save.isPending || create.isPending;
  const generalError = errors._ ?? (Object.keys(errors).some((n) => !n.startsWith('_') && !payload.fields[n]) ? Object.entries(errors).filter(([n]) => !n.startsWith('_') && !payload.fields[n]).map(([, m]) => m).join(' ') : null);
  const headerExt = detailExtensions('header', className);
  const panelExt = detailExtensions('panel', className);
  const thumb = payload.header.thumbnail?.thumbnail;
  const modified = obj.modificationDate ? i18n.relative(new Date(obj.modificationDate * 1000).toISOString()) : null;
  const title = mode === 'create' ? t('detail.newTitle', { cls: classTitle }) : payload.header.title || obj.key;

  return (
    <div className={`page detail-page${stale ? ' is-stale' : ''}`}>
      <header className="detail-header">
        <button type="button" className="icon-btn" onClick={() => leave(mode === 'edit' ? viewUrl(obj.id) : listUrl)} aria-label={t('detail.back')}>
          ←
        </button>
        {thumb ? <img className="detail-thumb" src={thumb} alt="" /> : <span className="detail-thumb detail-thumb-empty" aria-hidden />}
        {showCompleteness && (
          <button type="button" className="ring-btn" onClick={() => document.getElementById('section-_completeness')?.scrollIntoView({ behavior: 'smooth' })} title={t('completeness.title')}>
            <CompletenessRing score={currentScore?.score} size={46} label={t('completeness.title')} />
          </button>
        )}
        <div className="detail-title">
          <div className="crumbs muted small">
            <Link to={listUrl}>{classTitle}</Link>
            {obj.fullPath && <span className="mono"> · {obj.fullPath}</span>}
          </div>
          <h1>{title}</h1>
          <div className="detail-meta small">
            {payload.header.identifier && <span className="mono">{payload.header.identifier}</span>}
            {mode !== 'create' && <span className={`pill ${obj.published ? 'pill-on' : 'pill-off'}`}>{obj.published ? t('value.published') : t('value.draft')}</span>}
            {modified && (
              <span className="muted">
                {t('detail.changed', { when: modified })}
                {obj.modifiedBy ? ` · ${obj.modifiedBy}` : ''}
              </span>
            )}
            {dirty && <span className="pill pill-warn">{t('detail.unsaved')}</span>}
          </div>
        </div>
        <div className="detail-actions">
          {headerExt.map(([name, e]) => (
            <e.component key={name} payload={payload} refresh={refresh} />
          ))}
          {mode === 'view' && obj.id && workflows.length > 0 && <WorkflowMenu objectId={obj.id} workflows={workflows} disabled={dirty} />}
          {payload.layouts.length > 1 && (
            <select className="input input-sm" aria-label={t('detail.layout')} value={payload.layoutId} disabled={dirty} onChange={(e) => setLayout(e.target.value)}>
              {payload.layouts.map((l) => (
                <option key={l.id} value={l.id}>
                  {l.name}
                </option>
              ))}
            </select>
          )}
          {obj.id && bootstrap.adminUrl && (
            <a className="btn" href={`${bootstrap.adminUrl}/login/deeplink?object_${obj.id}_object`} target="_blank" rel="noreferrer">
              {t('list.openClassic')} ↗
            </a>
          )}
          {mode === 'view' && obj.id && (
            <>
              {obj.published
                ? payload.permissions.unpublish && (
                    <button type="button" className="btn" disabled={pending || dirty} onClick={() => submit({}, { published: false })}>
                      {t('detail.unpublish')}
                    </button>
                  )
                : payload.permissions.publish && (
                    <button type="button" className="btn" disabled={pending || dirty} onClick={() => submit({}, { published: true })}>
                      {t('detail.publish')}
                    </button>
                  )}
              {payload.permissions.save && (
                <Link className="btn btn-primary" to={`/classes/${className}/${obj.id}/edit?${searchParams}`}>
                  {t('detail.editAll')}
                </Link>
              )}
            </>
          )}
          {editAll && (
            <>
              <button type="button" className="btn" onClick={() => leave(mode === 'edit' ? viewUrl(obj.id) : listUrl)}>
                {t('common.cancel')}
              </button>
              <button type="button" className="btn btn-primary" disabled={pending || (mode === 'edit' && !dirty)} onClick={saveAll}>
                {pending ? t('detail.saving') : mode === 'create' ? t('detail.create') : t('detail.save')}
              </button>
            </>
          )}
        </div>
      </header>

      {conflict && (
        <div className="banner banner-warn" role="alert">
          <span>{t('detail.conflict')}</span>
          <button
            type="button"
            className="btn btn-sm"
            onClick={() => {
              setConflict(false);
              setDrafts({});
              setEditing(new Set());
              refresh();
            }}
          >
            {t('detail.reload')}
          </button>
        </div>
      )}
      {generalError && (
        <div className="banner banner-error" role="alert">
          {generalError}
        </div>
      )}

      <div className="detail-toolbar">
        <label className="inline">
          <span className="muted small">{t('detail.language')}</span>
          <select className="input input-sm" value={locale} disabled={dirty} title={dirty ? t('detail.saveFirst') : undefined} onChange={(e) => setLocale(e.target.value)}>
            {bootstrap.locales.map((l) => (
              <option key={l} value={l}>
                {l.toUpperCase()}
              </option>
            ))}
          </select>
        </label>
        {(channels.data?.length ?? 0) > 1 && (
          <label className="inline">
            <span className="muted small">{t('app.channel')}</span>
            <select className="input input-sm" value={channel} onChange={(e) => setChannel(e.target.value)}>
              {channels.data!.map((c) => (
                <option key={c.code} value={c.code}>
                  {c.name}
                </option>
              ))}
            </select>
          </label>
        )}
        <label className="check check-inline">
          <input type="checkbox" checked={onlyEmpty} onChange={(e) => setOnlyEmpty(e.target.checked)} />
          <span>{t('detail.onlyEmpty')}</span>
        </label>
        <input className="input input-sm detail-find" type="search" placeholder={t('detail.findField')} value={needle} onChange={(e) => setNeedle(e.target.value)} />
      </div>

      <div className="detail-body">
        <SectionNav
          sections={sections}
          stats={stats}
          extra={[
            ...(showCompleteness ? [{ id: '_completeness', title: t('completeness.title'), badge: currentScore ? `${currentScore.score}%` : undefined }] : []),
            ...(showHistory ? [{ id: '_history', title: t('history.title') }] : []),
          ]}
        />
        <div className="detail-sections">
          {mode === 'create' && (
            <CreateCard
              keyValue={key}
              onKey={setKey}
              parent={parent ?? { id: obj.parentId, path: '/' }}
              onParent={setParent}
              keyError={errors._key}
            />
          )}
          {sections.map((s) => {
            const shown = s.fields.filter(visible);
            if (!shown.length && (onlyEmpty || needle)) return null;
            const st = stats(s);
            const isEditing = editAll || editing.has(s.id);
            const canEditSection = payload.permissions.save && s.fields.some((n) => payload.fields[n]?.access.edit);
            return (
              <section key={s.id} id={`section-${s.id}`} className="detail-section" aria-labelledby={`h-${s.id}`}>
                <header className="section-head">
                  <h2 id={`h-${s.id}`}><LayoutIcon src={s.icon} />{s.title ?? classTitle}</h2>
                  <span className="muted small">{t('detail.filled', { filled: st.filled, total: st.total })}</span>
                  <span className="grow" />
                  {mode === 'view' &&
                    canEditSection &&
                    (isEditing ? (
                      <>
                        <button type="button" className="btn btn-sm" onClick={() => cancelSection(s)}>
                          {t('common.cancel')}
                        </button>
                        <button type="button" className="btn btn-sm btn-primary" disabled={savingSection === s.id} onClick={() => saveSection(s)}>
                          {savingSection === s.id ? t('detail.saving') : t('detail.save')}
                        </button>
                      </>
                    ) : (
                      <button type="button" className="btn btn-sm" onClick={() => setEditing((e) => new Set(e).add(s.id))}>
                        {t('detail.edit')}
                      </button>
                    ))}
                </header>
                <Items
                  items={s.items}
                  columns={s.columns}
                  render={(name) =>
                    visible(name) ? (
                      <FieldRow
                        key={name}
                        field={payload.fields[name]}
                        value={valueOf(name)}
                        editing={isEditing}
                        dirty={name in drafts}
                        error={errors[name]}
                        className={className}
                        locale={locale}
                        objectId={obj.id}
                        onChange={(v) => setValue(name, v)}
                      />
                    ) : null
                  }
                />
              </section>
            );
          })}
          {showCompleteness && completeness.data && (
            <CompletenessCard
              data={completeness.data}
              payload={payload}
              channel={channel}
              locale={locale}
              onPick={(c, l) => {
                setChannel(c);
                if (!dirty) setLocale(l);
              }}
              onJump={jump}
            />
          )}
          {showHistory && <HistoryCard payload={payload} workflows={workflows} locale={locale} />}
          {panelExt.map(([name, e]) => (
            <e.component key={name} payload={payload} refresh={refresh} />
          ))}
        </div>
      </div>
    </div>
  );
}

function Items({ items, columns, render }: { items: SectionItem[]; columns: 1 | 2; render: (name: string) => ReactNode }): ReactNode {
  const rows: ReactNode[] = [];
  items.forEach((item, i) => {
    if (item.kind === 'field') rows.push(render(item.name));
    else if (item.kind === 'text') rows.push(<div key={`t${i}`} className="layout-text is-wide" dangerouslySetInnerHTML={{ __html: sanitizeHtml(item.html) }} />);
    else {
      const inner = <Items items={item.items} columns={columns} render={render} />;
      rows.push(
        <div key={`b${i}`} className="layout-block is-wide">
          {item.title && <h3><LayoutIcon src={item.icon} />{item.title}</h3>}
          {inner}
        </div>,
      );
    }
  });
  return <div className={`field-grid cols-${columns}`}>{rows}</div>;
}

/** The icon a panel or tab has in the class layout, if any. */
function LayoutIcon({ src }: { src?: string | null }) {
  return src ? <img className="layout-icon" src={src} alt="" width={16} height={16} /> : null;
}

interface ExtraNav {
  id: string;
  title: string;
  badge?: string;
}

function SectionNav({ sections, stats, extra }: { sections: Section[]; stats: (s: Section) => { total: number; filled: number }; extra: ExtraNav[] }) {
  const [active, setActive] = useState<string | null>(sections[0]?.id ?? null);
  const ref = useRef<IntersectionObserver | null>(null);

  // highlight the section closest to the top of the viewport
  useEffect(() => {
    ref.current?.disconnect();
    const io = new IntersectionObserver(
      (entries) => {
        const top = entries.filter((e) => e.isIntersecting).sort((a, b) => a.boundingClientRect.top - b.boundingClientRect.top)[0];
        if (top) setActive(top.target.id.replace(/^section-/, ''));
      },
      { rootMargin: '-80px 0px -60% 0px' },
    );
    [...sections, ...extra].forEach((s) => {
      const el = document.getElementById(`section-${s.id}`);
      if (el) io.observe(el);
    });
    ref.current = io;
    return () => io.disconnect();
  }, [sections, extra.length]); // eslint-disable-line react-hooks/exhaustive-deps

  if (sections.length + extra.length < 2) return null;
  const go = (id: string) => {
    document.getElementById(`section-${id}`)?.scrollIntoView({ behavior: 'smooth', block: 'start' });
    setActive(id);
  };
  return (
    <nav className="section-nav" aria-label="Sections">
      {sections.map((s) => {
        const st = stats(s);
        return (
          <a
            key={s.id}
            href={`#section-${s.id}`}
            className={active === s.id ? 'is-active' : undefined}
            onClick={(e) => {
              e.preventDefault();
              go(s.id);
            }}
          >
            <span className="nav-label"><LayoutIcon src={s.icon} />{s.title}</span>
            <span className={`count${st.filled < st.total ? ' is-partial' : ''}`}>
              {st.filled}/{st.total}
            </span>
          </a>
        );
      })}
      {extra.map((x) => (
        <a
          key={x.id}
          href={`#section-${x.id}`}
          className={`nav-extra${active === x.id ? ' is-active' : ''}`}
          onClick={(e) => {
            e.preventDefault();
            go(x.id);
          }}
        >
          <span>{x.title}</span>
          {x.badge && <span className="count">{x.badge}</span>}
        </a>
      ))}
    </nav>
  );
}

function CreateCard({
  keyValue,
  onKey,
  parent,
  onParent,
  keyError,
}: {
  keyValue: string;
  onKey: (k: string) => void;
  parent: { id: number; path: string };
  onParent: (p: { id: number; path: string }) => void;
  keyError?: string;
}) {
  const { t } = useI18n();
  const [open, setOpen] = useState(false);
  const [q, setQ] = useState('');
  const folders = useFolders(q, open);
  return (
    <section className="detail-section">
      <header className="section-head">
        <h2>{t('detail.placement')}</h2>
      </header>
      <div className="field-grid cols-2">
        <div className={`field-row${keyError ? ' has-error' : ''}`}>
          <div className="field-label">
            <label htmlFor="f-_key">{t('detail.key')}</label>
            <span className="badge badge-req">{t('detail.req')}</span>
          </div>
          <div className="field-value">
            <input id="f-_key" className="input mono" autoFocus value={keyValue} aria-invalid={!!keyError} onChange={(e) => onKey(e.target.value)} />
          </div>
          {keyError && <div className="field-error">{keyError}</div>}
        </div>
        <div className="field-row">
          <div className="field-label">
            <label>{t('detail.folder')}</label>
          </div>
          <div className="field-value">
            <Popover.Root open={open} onOpenChange={setOpen}>
              <Popover.Trigger className="btn mono">{parent.path} ▾</Popover.Trigger>
              <Popover.Portal>
                <Popover.Content className="popover popover-wide" align="start" sideOffset={6} collisionPadding={12}>
                  <input className="input" autoFocus placeholder={t('filter.searchOptions')} value={q} onChange={(e) => setQ(e.target.value)} />
                  <div className="checklist-items">
                    {folders.data?.map((f) => (
                      <button
                        key={f.id}
                        type="button"
                        className="pick-row mono"
                        onClick={() => {
                          onParent(f);
                          setOpen(false);
                        }}
                      >
                        {f.path}
                      </button>
                    ))}
                  </div>
                </Popover.Content>
              </Popover.Portal>
            </Popover.Root>
          </div>
        </div>
      </div>
    </section>
  );
}
