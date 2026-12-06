import type { ComponentType } from 'react';
import type { FieldSchema, FilterConfig, FilterValue } from '../api/types';

export interface FilterContextInfo {
  className: string;
  locale: string;
}

export interface FilterEditorProps {
  field: FieldSchema;
  filter: FilterConfig;
  value: FilterValue;
  onChange: (value: FilterValue) => void;
  onApply: (value?: FilterValue) => void;
  ctx: FilterContextInfo;
}

export interface FilterSummaryProps {
  field: FieldSchema;
  value: FilterValue;
  ctx: FilterContextInfo;
}

export interface FilterWidgetUi {
  Editor: ComponentType<FilterEditorProps>;
  /** Short text for the filter button while the filter is active. */
  Summary: ComponentType<FilterSummaryProps>;
}

const widgets = new Map<string, FilterWidgetUi>();

/** Other bundles can add widgets the same way; the name must match the server side. */
export function registerFilterWidget(name: string, ui: FilterWidgetUi): void {
  widgets.set(name, ui);
}

export function getFilterWidget(name: string): FilterWidgetUi | undefined {
  return widgets.get(name);
}
