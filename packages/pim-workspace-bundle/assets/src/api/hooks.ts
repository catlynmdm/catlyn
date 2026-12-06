import { keepPreviousData, useQuery } from '@tanstack/react-query';
import { api } from './client';
import type { ClassConfig, ClassSchema, ClassSummary, ListingResult } from './types';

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
    queryFn: () => api<{ schema: ClassSchema; config: ClassConfig }>(`/classes/${encodeURIComponent(className!)}/schema`),
    enabled: !!className,
    staleTime: 5 * 60_000,
  });
}

export interface ListingParams {
  page: number;
  pageSize: number;
  sort?: string;
  locale: string;
}

export function useListing(className: string | undefined, params: ListingParams) {
  return useQuery({
    queryKey: ['listing', className, params],
    queryFn: () =>
      api<ListingResult>(`/classes/${encodeURIComponent(className!)}/objects`, {
        query: { ...params },
      }),
    enabled: !!className,
    placeholderData: keepPreviousData,
  });
}
