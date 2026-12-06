import { useMemo, useRef } from 'react';
import {
  flexRender,
  getCoreRowModel,
  useReactTable,
  type ColumnDef,
  type SortingState,
} from '@tanstack/react-table';
import { useVirtualizer } from '@tanstack/react-virtual';
import type { ClassConfig, ClassSchema, FieldSchema, ListingItem } from '../api/types';
import { resolveFieldUi } from '../fields/registry';
import { useI18n } from '../i18n';

interface Props {
  schema: ClassSchema;
  config: ClassConfig;
  items: ListingItem[];
  sort: SortingState;
  onSortChange: (sort: SortingState) => void;
  rowActions?: (item: ListingItem) => React.ReactNode;
  busy?: boolean;
}

interface ColumnMeta {
  width: number;
  align: 'left' | 'right' | 'center';
  sortable: boolean;
}

const ACTIONS_WIDTH = 56;

function defaultWidth(field: FieldSchema): number {
  if (field.type.startsWith('system.')) return 140;
  if (['checkbox', 'booleanSelect', 'image'].includes(field.type)) return 110;
  if (['numeric', 'slider', 'date'].includes(field.type)) return 130;
  return 180;
}

export function DataGrid({ schema, config, items, sort, onSortChange, rowActions, busy }: Props) {
  const i18n = useI18n();
  const scrollRef = useRef<HTMLDivElement>(null);

  const columns = useMemo<ColumnDef<ListingItem>[]>(() => {
    const byGroup = new Map<string, ColumnDef<ListingItem>[]>();
    const order: string[] = [];

    for (const col of config.grid.columns) {
      const field = schema.fields[col.field] ?? schema.systemFields[col.field];
      if (!field || !field.capabilities.grid) continue;
      const ui = resolveFieldUi(field, col.renderer);
      const meta: ColumnMeta = {
        width: col.width ?? (typeof field.width === 'number' && field.width > 60 ? field.width : defaultWidth(field)),
        align: ui.align ?? 'left',
        sortable: (col.sortable ?? true) && field.capabilities.sortable,
      };
      const def: ColumnDef<ListingItem> = {
        id: col.field,
        header: col.label ?? field.title,
        accessorFn: (row) => row.values[col.field],
        enableSorting: meta.sortable,
        meta,
        cell: (ctx) => ui.cell({ value: ctx.getValue(), field, i18n }),
      };
      const group = col.group ?? '';
      if (!byGroup.has(group)) {
        byGroup.set(group, []);
        order.push(group);
      }
      byGroup.get(group)!.push(def);
    }

    const labels = new Map(config.grid.groups.map((g) => [g.id, g.label]));
    const grouped: ColumnDef<ListingItem>[] = order.map((g) => ({
      id: `group:${g || 'none'}`,
      header: labels.get(g) ?? '',
      columns: byGroup.get(g)!,
    }));

    if (rowActions) {
      grouped.push({
        id: 'group:actions',
        header: '',
        columns: [
          {
            id: '@actions',
            header: '',
            enableSorting: false,
            meta: { width: ACTIONS_WIDTH, align: 'center', sortable: false } satisfies ColumnMeta,
            cell: (ctx) => rowActions(ctx.row.original),
          },
        ],
      });
    }
    return grouped;
  }, [schema, config, i18n, rowActions]);

  const table = useReactTable({
    data: items,
    columns,
    state: { sorting: sort },
    manualSorting: true,
    enableMultiSort: false,
    sortDescFirst: false,
    onSortingChange: (updater) => onSortChange(typeof updater === 'function' ? updater(sort) : updater),
    getCoreRowModel: getCoreRowModel(),
    getRowId: (row) => String(row.id),
  });

  const leafColumns = table.getVisibleLeafColumns();
  const template = leafColumns.map((c) => `${(c.columnDef.meta as ColumnMeta).width}px`).join(' ');
  const totalWidth = leafColumns.reduce((sum, c) => sum + (c.columnDef.meta as ColumnMeta).width, 0);

  const rows = table.getRowModel().rows;
  const virtualizer = useVirtualizer({
    count: rows.length,
    getScrollElement: () => scrollRef.current,
    estimateSize: () => 44,
    overscan: 12,
  });

  const [groupRow, headerRow] = table.getHeaderGroups();

  return (
    <div className={`grid-scroll${busy ? ' is-busy' : ''}`} ref={scrollRef} role="grid" aria-rowcount={rows.length}>
      <div className="grid-inner" style={{ width: totalWidth, minWidth: '100%' }}>
        <div className="grid-head">
          <div className="grid-band" style={{ gridTemplateColumns: template }}>
            {groupRow.headers.map((h) => (
              <div
                key={h.id}
                className={`band-cell${h.column.columnDef.header ? '' : ' band-blank'}`}
                style={{ gridColumn: `span ${h.colSpan}` }}
              >
                {flexRender(h.column.columnDef.header, h.getContext())}
              </div>
            ))}
          </div>
          <div className="grid-row grid-header" style={{ gridTemplateColumns: template }} role="row">
            {headerRow.headers.map((h) => {
              const meta = h.column.columnDef.meta as ColumnMeta;
              const dir = h.column.getIsSorted();
              return (
                <div
                  key={h.id}
                  role="columnheader"
                  aria-sort={dir === 'asc' ? 'ascending' : dir === 'desc' ? 'descending' : 'none'}
                  className={`hcell align-${meta.align}${meta.sortable ? ' sortable' : ''}${dir ? ' sorted' : ''}`}
                  onClick={meta.sortable ? h.column.getToggleSortingHandler() : undefined}
                >
                  <span className="hcell-label">{flexRender(h.column.columnDef.header, h.getContext())}</span>
                  {meta.sortable && <span className="sort-ind">{dir === 'asc' ? '▲' : dir === 'desc' ? '▼' : '↕'}</span>}
                </div>
              );
            })}
          </div>
        </div>

        <div className="grid-body" style={{ height: virtualizer.getTotalSize() }}>
          {virtualizer.getVirtualItems().map((v) => {
            const row = rows[v.index];
            return (
              <div
                key={row.id}
                role="row"
                className="grid-row body-row"
                style={{ gridTemplateColumns: template, transform: `translateY(${v.start}px)` }}
              >
                {row.getVisibleCells().map((cell) => {
                  const meta = cell.column.columnDef.meta as ColumnMeta;
                  return (
                    <div key={cell.id} role="gridcell" className={`cell align-${meta.align}`}>
                      {flexRender(cell.column.columnDef.cell, cell.getContext())}
                    </div>
                  );
                })}
              </div>
            );
          })}
        </div>
      </div>
    </div>
  );
}
