import { useCallback, useEffect, useMemo, useState } from 'react';
import * as Dropdown from '@radix-ui/react-dropdown-menu';
import { Link, useParams } from 'react-router';
import type { SortingState } from '@tanstack/react-table';
import * as Tooltip from '@radix-ui/react-tooltip';
import { useClassSchema, useListing, useViews } from '../api/hooks';
import type { GridColumnConfig, ListingItem } from '../api/types';
import { ApiError } from '../api/client';
import { bootstrap } from '../bootstrap';
import { DataGrid } from '../grid/DataGrid';
import { ColumnsMenu } from '../grid/ColumnsMenu';
import { FilterBar } from '../filters/FilterBar';
import { SearchBox } from '../filters/SearchBox';
import { ViewsMenu } from '../views/ViewsMenu';
import { useI18n } from '../i18n';
import { useChannelParam, useDataLocale } from '../useDataLocale';
import { cleanFilters, toViewState, useListState } from '../listState';
import { EmptyState, ErrorState } from '../components/States';
import { BulkBar } from '../bulk/BulkBar';
import { canBulkEdit, canExport } from '../bulk/permissions';
import { useStartJob } from '../api/hooks';
import type { JobSelection } from '../api/types';

const PAGE_SIZES = [25, 50, 100, 200];
const OTHER_GROUP = '_other';

function parseSort(value: string | null): SortingState {
  if (!value) return [];
  return value.startsWith('-') ? [{ id: value.slice(1), desc: true }] : [{ id: value, desc: false }];
}

export function ObjectListPage() {
  const { className } = useParams();
  const { t, number } = useI18n();
  const [locale] = useDataLocale();
  const [channel] = useChannelParam();
  const schemaQuery = useClassSchema(className);
  const viewsQuery = useViews(className);
  const { state, update, setFilter, applyView, hasAnyState } = useListState();
  const schema = schemaQuery.data?.schema;
  const config = schemaQuery.data?.config;

  // first visit without any list state in the URL: open the user's or the class default view
  const defaultView = viewsQuery.data?.views.find((v) => v.id === viewsQuery.data?.defaultViewId) ?? null;
  useEffect(() => {
    if (!hasAnyState && defaultView) applyView(defaultView, { replace: true });
  }, [className, hasAnyState, defaultView]); // eslint-disable-line react-hooks/exhaustive-deps
  const waitingForView = !hasAnyState && (viewsQuery.isLoading || !!defaultView);

  const fallbackSort = config?.grid.defaultSort
    ? `${config.grid.defaultSort.direction === 'desc' ? '-' : ''}${config.grid.defaultSort.field}`
    : null;
  const sortParam = state.sort ?? fallbackSort;
  const pageSize = state.pageSize ?? config?.grid.pageSize ?? bootstrap.defaultPageSize ?? 50;
  const filters = useMemo(() => cleanFilters(state.filters), [state.filters]);
  const filtered = Object.keys(filters).length > 0 || !!state.q;

  const listing = useListing(
    config ? className : undefined,
    {
      page: state.page,
      pageSize,
      sort: sortParam ?? undefined,
      locale,
      filters,
      q: state.q || undefined,
      channel: channel ?? undefined,
      fields: state.columns ?? undefined,
    },
    !waitingForView,
  );

  const columnFields = state.columns ?? config?.grid.columns.map((c) => c.field) ?? [];
  const gridColumns = useMemo<GridColumnConfig[]>(
    () => columnFields.map((f) => config?.grid.columns.find((c) => c.field === f) ?? { field: f, group: OTHER_GROUP }),
    [columnFields.join(','), config], // eslint-disable-line react-hooks/exhaustive-deps
  );
  const groups = useMemo(() => [...(config?.grid.groups ?? []), { id: OTHER_GROUP, label: t('grid.otherFields') }], [config, t]);

  const rowActions = useCallback(
    (item: ListingItem) => (
      <Tooltip.Root>
        <Tooltip.Trigger asChild>
          <a
            className="icon-btn"
            href={`${bootstrap.adminUrl}/login/deeplink?object_${item.id}_object`}
            target="_blank"
            rel="noreferrer"
            aria-label={t('list.openClassic')}
          >
            ↗
          </a>
        </Tooltip.Trigger>
        <Tooltip.Portal>
          <Tooltip.Content className="tooltip" side="left" sideOffset={4}>
            {t('list.openClassic')}
          </Tooltip.Content>
        </Tooltip.Portal>
      </Tooltip.Root>
    ),
    [t],
  );

  // selection: picked ids, or "everything matching" once the user asks for it
  const [selected, setSelected] = useState<Set<number>>(new Set());
  const [allMatching, setAllMatching] = useState(false);
  const selectionKey = JSON.stringify([className, filters, state.q, locale, channel]);
  useEffect(() => {
    setSelected(new Set());
    setAllMatching(false);
  }, [selectionKey]);
  const onSelectedChange = useCallback((next: Set<number> | ((prev: Set<number>) => Set<number>)) => {
    setSelected(next);
    setAllMatching(false);
  }, []);
  const matching: JobSelection = { all: true, filters, q: state.q || undefined, locale, channel: channel ?? undefined, sort: sortParam ?? undefined };
  const startExport = useStartJob(className ?? '');

  const rowHref = useCallback(
    (item: ListingItem) => `/classes/${className}/${item.id}?locale=${locale}${channel ? `&channel=${channel}` : ''}`,
    [className, locale, channel],
  );

  if (schemaQuery.isError) {
    const err = schemaQuery.error;
    return (
      <div className="page">
        {err instanceof ApiError && err.status === 404 ? (
          <EmptyState text={t('class.unknown')} />
        ) : (
          <ErrorState message={err.message} onRetry={() => schemaQuery.refetch()} />
        )}
      </div>
    );
  }

  const data = listing.data;
  const total = data?.total ?? 0;
  const pages = Math.max(1, Math.ceil(total / pageSize));
  const from = total ? (state.page - 1) * pageSize + 1 : 0;
  const to = Math.min(total, state.page * pageSize);
  const activeViewId = state.view && state.view !== 'default' ? Number(state.view) : null;
  const searchTitles = (config?.search.fields ?? []).map((f) => schema?.fields[f]?.title ?? schema?.systemFields[f]?.title ?? f);
  const canConfigure = bootstrap.user.admin || bootstrap.user.permissions.catlyn_workspace_configure_classes;
  const clearAll = () => update({ filters: {}, q: '' });

  return (
    <Tooltip.Provider delayDuration={300}>
      <div className="page page-list">
        <div className="page-head">
          <div className="title-row">
            {schema?.class.icon && <img className="page-icon" src={schema.class.icon} alt="" />}
            <h1>{schema?.class.title ?? className}</h1>
            {config?.isDefault && (
              <span className="tag" title={t('list.defaultConfigHint')}>
                {t('list.defaultConfig')}
              </span>
            )}
            {canConfigure && schema && (
              <Link className="btn-link" to={`/settings/classes/${schema.class.name}`}>
                {t('settings.configure')}
              </Link>
            )}
            <span className="grow" />
            {schema && (
              <Link className="btn btn-primary" to={`/classes/${schema.class.name}/new?locale=${locale}`}>
                + {t('detail.add')}
              </Link>
            )}
          </div>
          <div className="muted count-line" aria-live="polite">
            {!data
              ? t('list.loading')
              : filtered
                ? t('list.matching', { count: number(total) })
                : t('list.count', { from: number(from), to: number(to), total: number(total) })}
          </div>
        </div>

        {schema && config && (
          <div className="toolbar">
            <SearchBox
              value={state.q}
              onChange={(q) => update({ q })}
              placeholder={searchTitles.length ? t('search.placeholder', { fields: searchTitles.join(', ') }) : t('search.label')}
            />
            <ViewsMenu
              className={schema.class.name}
              views={viewsQuery.data}
              activeId={activeViewId}
              current={toViewState(state)}
              onApply={(v) => applyView(v)}
            />
            <div className="toolbar-spacer" />
            {canExport() && (
              <Dropdown.Root>
                <Dropdown.Trigger className="btn" disabled={startExport.isPending}>
                  {t('export.title')} ▾
                </Dropdown.Trigger>
                <Dropdown.Portal>
                  <Dropdown.Content className="menu" align="end" sideOffset={6}>
                    <div className="menu-head">{t('export.currentView', { count: number(total) })}</div>
                    {(['csv', 'xlsx'] as const).map((f) => (
                      <Dropdown.Item
                        key={f}
                        className="menu-item"
                        onSelect={() => startExport.mutate({ type: 'export', selection: matching, options: { format: f, fields: columnFields } })}
                      >
                        {t(`export.${f}`)}
                      </Dropdown.Item>
                    ))}
                  </Dropdown.Content>
                </Dropdown.Portal>
              </Dropdown.Root>
            )}
            <ColumnsMenu
              schema={schema}
              config={config}
              columns={columnFields}
              custom={state.columns !== null}
              onChange={(columns) => update({ columns }, { replace: false })}
            />
          </div>
        )}

        {schema && config && (
          <FilterBar
            schema={schema}
            filters={config.filters}
            value={state.filters}
            onChange={setFilter}
            onClear={() => update({ filters: {} })}
            ctx={{ className: schema.class.name, locale }}
          />
        )}

        {startExport.isError && <div className="banner banner-error">{startExport.error.message}</div>}
        {schema && (selected.size > 0 || allMatching) && (
          <BulkBar
            schema={schema}
            count={allMatching ? total : selected.size}
            selection={allMatching ? matching : { ids: [...selected] }}
            locale={locale}
            exportFields={columnFields}
            selectAll={
              !allMatching && data && total > data.items.length && data.items.every((i) => selected.has(i.id))
                ? { total, onSelect: () => setAllMatching(true) }
                : null
            }
            onClear={() => onSelectedChange(new Set())}
            onStarted={() => onSelectedChange(new Set())}
          />
        )}

        <div className="panel">
          {!schema || !config || (!data && !listing.isError) ? (
            <div className="grid-loading" aria-label={t('list.loading')}>
              {Array.from({ length: 8 }).map((_, i) => (
                <div key={i} className="skeleton-row" />
              ))}
            </div>
          ) : listing.isError ? (
            <ErrorState message={listing.error.message} onRetry={() => listing.refetch()} />
          ) : data && data.items.length === 0 ? (
            <div className="state">
              <span>{filtered ? t('list.noMatch') : t('list.empty')}</span>
              {filtered && (
                <button className="btn" onClick={clearAll}>
                  {t('filter.clearAll')}
                </button>
              )}
            </div>
          ) : (
            <DataGrid
              schema={schema}
              columns={gridColumns}
              groups={groups}
              titleField={config.grid.titleField}
              items={data?.items ?? []}
              sort={parseSort(sortParam)}
              onSortChange={(sort) => {
                const s = sort[0];
                update({ sort: s ? `${s.desc ? '-' : ''}${s.id}` : null });
              }}
              rowActions={bootstrap.adminUrl ? rowActions : undefined}
              rowHref={rowHref}
              {...(canBulkEdit() || canExport() ? { selected, onSelectedChange } : {})}
              busy={listing.isFetching}
            />
          )}

          <div className="pager">
            <span className="muted">{t('list.page', { page: number(state.page), pages: number(pages) })}</span>
            <div className="pager-buttons">
              <label className="pager-size">
                <span className="muted">{t('list.perPage')}</span>
                <select
                  className="input input-sm"
                  value={pageSize}
                  onChange={(e) => update({ pageSize: Number(e.target.value) === config?.grid.pageSize ? null : Number(e.target.value) })}
                >
                  {[...new Set([...PAGE_SIZES, pageSize])].sort((a, b) => a - b).map((n) => (
                    <option key={n} value={n}>
                      {n}
                    </option>
                  ))}
                </select>
              </label>
              <button className="btn" disabled={state.page <= 1} onClick={() => update({ page: state.page - 1 })}>
                {t('list.prev')}
              </button>
              <button className="btn" disabled={state.page >= pages} onClick={() => update({ page: state.page + 1 })}>
                {t('list.next')}
              </button>
            </div>
          </div>
        </div>
      </div>
    </Tooltip.Provider>
  );
}
