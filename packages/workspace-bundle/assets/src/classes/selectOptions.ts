import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { api } from '../api/client';

/** Where a select field uses a set: a class, field collection, object brick or classification store. */
export interface OptionUsage {
  kind: 'class' | 'fieldcollection' | 'objectbrick' | 'classificationstore';
  class: string;
  field: string;
}

export interface SelectOptionSummary {
  id: string;
  group: string;
  enumName: string;
  options: number;
  usage: OptionUsage[];
  writable: boolean;
}

export interface SelectOption {
  value: string;
  label: string;
  name: string;
}

export interface SelectOptionSet {
  id: string;
  group: string;
  enumName: string;
  useTraits: string;
  implementsInterfaces: string;
  options: SelectOption[];
  usage: OptionUsage[];
  writable: boolean;
}

const base = '/class-editor/selectoptions';
const one = (id: string) => `${base}/${encodeURIComponent(id)}`;

export function useSelectOptionSets(enabled = true) {
  return useQuery({
    queryKey: ['class-editor', 'selectoptions'],
    queryFn: () => api<{ selectOptions: SelectOptionSummary[]; provider: string }>(base),
    enabled,
  });
}

export function useSelectOptionSet(id: string) {
  return useQuery({
    queryKey: ['class-editor', 'selectoptions', id],
    queryFn: () => api<{ selectOptions: SelectOptionSet }>(one(id)).then((r) => r.selectOptions),
  });
}

export function useCreateSelectOptionSet() {
  const client = useQueryClient();
  return useMutation({
    mutationFn: (input: { id: string; group: string }) =>
      api<{ selectOptions: SelectOptionSet }>(base, { method: 'POST', body: JSON.stringify(input) }).then((r) => r.selectOptions),
    onSuccess: () => client.invalidateQueries({ queryKey: ['class-editor', 'selectoptions'] }),
  });
}

export function useSaveSelectOptionSet(id: string) {
  const client = useQueryClient();
  return useMutation({
    mutationFn: (input: Pick<SelectOptionSet, 'group' | 'useTraits' | 'implementsInterfaces' | 'options'>) =>
      api<{ selectOptions: SelectOptionSet }>(one(id), { method: 'PUT', body: JSON.stringify(input) }).then((r) => r.selectOptions),
    onSuccess: (r) => {
      client.setQueryData(['class-editor', 'selectoptions', id], r);
      return client.invalidateQueries({ queryKey: ['class-editor', 'selectoptions'], exact: true });
    },
  });
}

export function useDeleteSelectOptionSet() {
  const client = useQueryClient();
  return useMutation({
    mutationFn: (id: string) => api<{ deleted: string }>(one(id), { method: 'DELETE' }),
    onSuccess: () => client.invalidateQueries({ queryKey: ['class-editor', 'selectoptions'] }),
  });
}

/** Moves the option at `from` one place up (-1) or down (+1). */
export function moveOption<T>(list: T[], from: number, step: -1 | 1): T[] {
  const to = from + step;
  if (to < 0 || to >= list.length) return list;
  const next = [...list];
  [next[from], next[to]] = [next[to], next[from]];
  return next;
}
