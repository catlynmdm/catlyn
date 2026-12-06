import { useCallback } from 'react';
import { useParams, useSearchParams } from 'react-router-dom';
import type { SortingState } from '@tanstack/react-table';
import * as Tooltip from '@radix-ui/react-tooltip';
import { useClassSchema, useListing } from '../api/hooks';
import type { ListingItem } from '../api/types';
import { ApiError } from '../api/client';
import { bootstrap } from '../bootstrap';
import { DataGrid } from '../grid/DataGrid';
import { useI18n } from '../i18n';
import { useDataLocale } from '../useDataLocale';
import { EmptyState, ErrorState } from '../components/States';

function parseSort(value: string | null): SortingState {
  if (!value) return [];
  return value.startsWith('-') ? [{ id: value.slice(1), desc: true }] : [{ id: value, desc: false }];
}

export function ObjectListPage() {
  const { className } = useParams();
  const { t, number } = useI18n();
  const [params, setParams] = useSearchParams();
  const [locale] = useDataLocale();
  const schemaQuery = useClassSchema(className);
  const config = schemaQuery.data?.config;

  const fallbackSort = config?.grid.defaultSort
    ? `${config.grid.defaultSort.direction === 'desc' ? '-' : ''}${config.grid.defaultSort.field}`
    : null;
  const sortParam = params.get('sort') ?? fallbackSort;
  const page = Math.max(1, Number(params.get('page')) || 1);
  const pageSize = config?.grid.pageSize ?? bootstrap.defaultPageSize ?? 50;

  const listing = useListing(config ? className : undefined, {
    page,
    pageSize,
    sort: sortParam ?? undefined,
    locale,
  });

  const update = (patch: Record<string, string | null>) =>
    setParams((prev) => {
      const next = new URLSearchParams(prev);
      Object.entries(patch).forEach(([k, v]) => (v === null ? next.delete(k) : next.set(k, v)));
      return next;
    });

  const onSortChange = (sort: SortingState) => {
    const s = sort[0];
    update({ sort: s ? `${s.desc ? '-' : ''}${s.id}` : null, page: null });
  };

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

  const schema = schemaQuery.data?.schema;
  const data = listing.data;
  const total = data?.total ?? 0;
  const pages = Math.max(1, Math.ceil(total / pageSize));
  const from = total ? (page - 1) * pageSize + 1 : 0;
  const to = Math.min(total, page * pageSize);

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
          </div>
          <div className="muted count-line">
            {data ? t('list.count', { from: number(from), to: number(to), total: number(total) }) : t('list.loading')}
          </div>
        </div>

        <div className="panel">
          {!schema || !config || (listing.isLoading && !data) ? (
            <div className="grid-loading">
              {Array.from({ length: 8 }).map((_, i) => (
                <div key={i} className="skeleton-row" />
              ))}
            </div>
          ) : listing.isError ? (
            <ErrorState message={listing.error.message} onRetry={() => listing.refetch()} />
          ) : data && data.items.length === 0 ? (
            <EmptyState text={t('list.empty')} />
          ) : (
            <DataGrid
              schema={schema}
              config={config}
              items={data?.items ?? []}
              sort={parseSort(sortParam)}
              onSortChange={onSortChange}
              rowActions={rowActions}
              busy={listing.isFetching}
            />
          )}

          <div className="pager">
            <span className="muted">{t('list.page', { page: number(page), pages: number(pages) })}</span>
            <div className="pager-buttons">
              <button className="btn" disabled={page <= 1} onClick={() => update({ page: String(page - 1) })}>
                {t('list.prev')}
              </button>
              <button className="btn" disabled={page >= pages} onClick={() => update({ page: String(page + 1) })}>
                {t('list.next')}
              </button>
            </div>
          </div>
        </div>
      </div>
    </Tooltip.Provider>
  );
}
