import { keepPreviousData, useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { api } from './client';
import type {
  ClassConfig,
  ClassSchema,
  ClassSummary,
  DetailAsset,
  DetailPayload,
  FilterState,
  ListingResult,
  RelationOption,
  SavedView,
  ViewList,
  ViewState,
} from './types';

const enc = encodeURIComponent;

export function useClasses() {
  return useQuery({
    queryKey: ['classes'],
    queryFn: () => api<{ classes: ClassSummary[] }>('/classes').then((r) => r.classes),
    staleTime: 60_000,
  });
}

export function useClassSchema(className: string | undefined) {
  return useQuery({
    queryKey: ['schema', className],
    queryFn: () => api<{ schema: ClassSchema; config: ClassConfig }>(`/classes/${enc(className!)}/schema`),
    enabled: !!className,
    staleTime: 5 * 60_000,
  });
}

export interface ListingParams {
  page: number;
  pageSize: number;
  sort?: string;
  locale: string;
  filters?: FilterState;
  q?: string;
  fields?: string[];
}

export function listingQuery(className: string, params: ListingParams) {
  const { filters, fields, ...rest } = params;
  return api<ListingResult>(`/classes/${enc(className)}/objects`, {
    query: {
      ...rest,
      filters: filters && Object.keys(filters).length ? JSON.stringify(filters) : undefined,
      fields: fields?.length ? fields.join(',') : undefined,
    },
  });
}

export function useListing(className: string | undefined, params: ListingParams, enabled = true) {
  return useQuery({
    queryKey: ['listing', className, params],
    queryFn: () => listingQuery(className!, params),
    enabled: !!className && enabled,
    placeholderData: keepPreviousData,
  });
}

export function useSaveConfig(className: string) {
  const qc = useQueryClient();
  return useMutation({
    mutationFn: (config: Partial<ClassConfig>) =>
      api<{ config: ClassConfig }>(`/classes/${enc(className)}/config`, { method: 'PUT', body: JSON.stringify(config) }),
    onSuccess: () => qc.invalidateQueries({ queryKey: ['schema', className] }),
  });
}

export function useResetConfig(className: string) {
  const qc = useQueryClient();
  return useMutation({
    mutationFn: () => api<{ config: ClassConfig }>(`/classes/${enc(className)}/config`, { method: 'DELETE' }),
    onSuccess: () => qc.invalidateQueries({ queryKey: ['schema', className] }),
  });
}

export function useViews(className: string | undefined) {
  return useQuery({
    queryKey: ['views', className],
    queryFn: () => api<ViewList>(`/classes/${enc(className!)}/views`),
    enabled: !!className,
    staleTime: 60_000,
  });
}

export interface ViewInput {
  name?: string;
  state?: ViewState;
  sharedRoles?: number[];
  classDefault?: boolean;
}

export function useViewMutations(className: string) {
  const qc = useQueryClient();
  const refresh = () => qc.invalidateQueries({ queryKey: ['views', className] });
  return {
    create: useMutation({
      mutationFn: (input: ViewInput) =>
        api<{ view: SavedView }>(`/classes/${enc(className)}/views`, { method: 'POST', body: JSON.stringify(input) }),
      onSuccess: refresh,
    }),
    update: useMutation({
      mutationFn: ({ id, ...input }: ViewInput & { id: number }) =>
        api<{ view: SavedView }>(`/views/${id}`, { method: 'PUT', body: JSON.stringify(input) }),
      onSuccess: refresh,
    }),
    remove: useMutation({
      mutationFn: (id: number) => api(`/views/${id}`, { method: 'DELETE' }),
      onSuccess: refresh,
    }),
    setDefault: useMutation({
      mutationFn: (viewId: number | null) =>
        api(`/classes/${enc(className)}/views/default`, { method: 'PUT', body: JSON.stringify({ viewId }) }),
      onSuccess: refresh,
    }),
  };
}

export function useRoles(enabled = true) {
  return useQuery({
    queryKey: ['roles'],
    queryFn: () => api<{ roles: { id: number; name: string }[] }>('/roles').then((r) => r.roles),
    enabled,
    staleTime: 5 * 60_000,
  });
}

export function useUsers(enabled = true) {
  return useQuery({
    queryKey: ['users'],
    queryFn: () => api<{ users: { id: number; name: string }[] }>('/users').then((r) => r.users),
    enabled,
    staleTime: 5 * 60_000,
  });
}

/** Search candidates (q) or resolve labels for already selected ids. */
export function useRelationOptions(className: string, field: string, locale: string, opts: { q?: string; ids?: number[] }) {
  const ids = opts.ids?.length ? [...opts.ids].sort((a, b) => a - b).join(',') : undefined;
  return useQuery({
    queryKey: ['relation-options', className, field, locale, ids ?? null, ids ? null : opts.q ?? ''],
    queryFn: () =>
      api<{ options: RelationOption[] }>(`/classes/${enc(className)}/relation-options`, {
        query: { field, locale, ids, q: ids ? undefined : opts.q },
      }).then((r) => r.options),
    staleTime: 60_000,
    placeholderData: keepPreviousData,
  });
}

export interface DetailQuery {
  locale: string;
  layout?: string | null;
}

export function useObject(id: number | undefined, q: DetailQuery) {
  return useQuery({
    queryKey: ['object', id, q.locale, q.layout ?? null],
    queryFn: () => api<DetailPayload>(`/objects/${id}`, { query: { locale: q.locale, layout: q.layout ?? undefined } }),
    enabled: !!id,
    placeholderData: keepPreviousData,
  });
}

export function useNewObject(className: string | undefined, q: DetailQuery & { parentId?: number }) {
  return useQuery({
    queryKey: ['object-new', className, q.locale, q.layout ?? null, q.parentId ?? null],
    queryFn: () =>
      api<DetailPayload>(`/classes/${enc(className!)}/new`, {
        query: { locale: q.locale, layout: q.layout ?? undefined, parentId: q.parentId },
      }),
    enabled: !!className,
    staleTime: Infinity,
  });
}

export interface SaveInput {
  values: Record<string, unknown>;
  locale: string;
  layout?: string | null;
  modificationDate?: number | null;
  published?: boolean;
  note?: string;
}

export function useSaveObject(id: number) {
  const qc = useQueryClient();
  return useMutation({
    mutationFn: (input: SaveInput) => api<DetailPayload>(`/objects/${id}`, { method: 'PUT', body: JSON.stringify(input) }),
    onSuccess: (data, input) => {
      qc.setQueryData(['object', id, input.locale, input.layout ?? null], data);
      qc.invalidateQueries({ queryKey: ['object', id] });
      qc.invalidateQueries({ queryKey: ['listing'] });
    },
  });
}

export function useCreateObject(className: string) {
  const qc = useQueryClient();
  return useMutation({
    mutationFn: (input: SaveInput & { key: string; parentId: number }) =>
      api<DetailPayload>(`/classes/${enc(className)}/objects`, { method: 'POST', body: JSON.stringify(input) }),
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: ['listing'] });
      qc.invalidateQueries({ queryKey: ['classes'] });
    },
  });
}

export function useAssets(q: string, type: string | undefined, enabled: boolean) {
  return useQuery({
    queryKey: ['assets', q, type ?? null],
    queryFn: () => api<{ assets: DetailAsset[] }>('/assets', { query: { q, type } }).then((r) => r.assets),
    enabled,
    placeholderData: keepPreviousData,
  });
}

export function useUploadAsset() {
  const qc = useQueryClient();
  return useMutation({
    mutationFn: async (file: File) => {
      const body = new FormData();
      body.append('file', file);
      return api<{ asset: DetailAsset }>('/assets', { method: 'POST', body }).then((r) => r.asset);
    },
    onSuccess: () => qc.invalidateQueries({ queryKey: ['assets'] }),
  });
}

export function useFolders(q: string, enabled: boolean) {
  return useQuery({
    queryKey: ['folders', q],
    queryFn: () => api<{ folders: { id: number; path: string }[] }>('/folders', { query: { q } }).then((r) => r.folders),
    enabled,
    placeholderData: keepPreviousData,
  });
}
