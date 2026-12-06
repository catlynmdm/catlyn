import type { ReactNode } from 'react';
import type { FieldSchema, ListingItem } from '../api/types';
import type { I18n } from '../i18n';

export interface CellProps {
  value: unknown;
  field: FieldSchema;
  i18n: I18n;
  row?: ListingItem;
}

/**
 * What the UI knows about a data type. Only `cell` exists for now; detail view,
 * editor and filter slots get filled in by later phases.
 */
export interface FieldTypeUi {
  cell: (props: CellProps) => ReactNode;
  align?: 'left' | 'right' | 'center';
  view?: (props: CellProps) => ReactNode;
  editor?: unknown;
  filter?: unknown;
}

const types = new Map<string, FieldTypeUi>();
const renderers = new Map<string, FieldTypeUi>();

export function registerFieldType(names: string | string[], ui: FieldTypeUi): void {
  (Array.isArray(names) ? names : [names]).forEach((n) => types.set(n, ui));
}

/** Named presentation variants a grid column can ask for ("badge", "mono", ...). */
export function registerRenderer(name: string, ui: FieldTypeUi): void {
  renderers.set(name, ui);
}

const fallback: FieldTypeUi = {
  cell: ({ value, i18n }) => (isEmpty(value) ? <Empty i18n={i18n} /> : <span className="cell-text">{String(value)}</span>),
};

export function resolveFieldUi(field: FieldSchema, renderer?: string): FieldTypeUi {
  return (renderer && renderers.get(renderer)) || types.get(field.type) || fallback;
}

export function isEmpty(value: unknown): boolean {
  return value === null || value === undefined || value === '' || (Array.isArray(value) && value.length === 0);
}

export function Empty({ i18n }: { i18n: I18n }) {
  return <span className="cell-empty">{i18n.t('value.empty')}</span>;
}

export function optionLabel(field: FieldSchema, value: string): string {
  return field.config?.options?.find((o) => o.value === value)?.label ?? value;
}
