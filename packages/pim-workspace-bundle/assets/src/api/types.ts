export interface ClassSummary {
  id: string;
  name: string;
  title: string;
  icon: string | null;
  count: number;
}

export interface FieldCapabilities {
  grid: boolean;
  sortable: boolean;
  filterable: boolean;
  editable: boolean;
}

export interface FieldOption {
  value: string;
  label: string;
}

export interface FieldSchema {
  name: string;
  type: string;
  title: string;
  tooltip?: string | null;
  mandatory?: boolean;
  localized: boolean;
  noteditable?: boolean;
  invisible?: boolean;
  width?: number | string | null;
  supported?: boolean;
  system?: boolean;
  capabilities: FieldCapabilities;
  config?: {
    options?: FieldOption[];
    withTime?: boolean;
    integer?: boolean;
    decimalPrecision?: number | null;
    triState?: boolean;
    labels?: { yes?: string | null; no?: string | null; empty?: string | null };
    [key: string]: unknown;
  };
}

export interface LayoutNode {
  kind: string;
  name?: string;
  title?: string | null;
  icon?: string | null;
  field?: string;
  html?: string;
  children?: LayoutNode[];
}

export interface ClassSchema {
  class: { id: string; name: string; title: string; icon: string | null; hasLocalizedFields: boolean };
  locales: string[];
  fields: Record<string, FieldSchema>;
  systemFields: Record<string, FieldSchema>;
  layout: LayoutNode[];
}

export interface GridColumnConfig {
  field: string;
  group?: string;
  label?: string;
  width?: number;
  sortable?: boolean;
  pinned?: 'left' | 'right';
  renderer?: string;
}

export interface ClassConfig {
  isDefault: boolean;
  grid: {
    pageSize: number;
    titleField: string | null;
    identifierField: string | null;
    groups: { id: string; label: string }[];
    columns: GridColumnConfig[];
    defaultSort?: { field: string; direction: 'asc' | 'desc' };
  };
}

export interface AssetRef {
  id: number;
  filename: string;
  path: string;
  thumbnail: string | null;
}

export interface ListingItem {
  id: number;
  key: string;
  path: string;
  published: boolean;
  modificationDate: number;
  values: Record<string, unknown>;
}

export interface ListingResult {
  total: number;
  page: number;
  pageSize: number;
  locale: string;
  fields: string[];
  items: ListingItem[];
}
