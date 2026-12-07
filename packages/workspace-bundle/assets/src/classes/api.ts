import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { api } from '../api/client';
import type { ClassSchema } from '../api/types';
import type { Backup, ClassDiff, ClassDocument, ClassSummary, TypeInfo } from './types';

const json = (body: unknown) => JSON.stringify(body);

export interface EditorClass {
  document: ClassDocument;
  writable: boolean;
}

export function useEditorTypes() {
  return useQuery({
    queryKey: ['class-editor', 'types'],
    queryFn: () => api<{ types: TypeInfo[]; classes: { id: string; name: string }[] }>('/class-editor/types'),
    staleTime: 300_000,
  });
}

export function useEditorClasses() {
  return useQuery({
    queryKey: ['class-editor', 'classes'],
    queryFn: () => api<{ classes: ClassSummary[] }>('/class-editor/classes').then((r) => r.classes),
  });
}

export function useEditorClass(id: string) {
  return useQuery({
    queryKey: ['class-editor', 'class', id],
    queryFn: () => api<{ class: EditorClass }>(`/class-editor/classes/${encodeURIComponent(id)}`).then((r) => r.class),
  });
}

export function useBackups(id: string) {
  return useQuery({
    queryKey: ['class-editor', 'backups', id],
    queryFn: () => api<{ backups: Backup[] }>(`/class-editor/classes/${encodeURIComponent(id)}/backups`).then((r) => r.backups),
  });
}

export const fetchBackup = (id: string, backup: number) =>
  api<{ document: ClassDocument }>(`/class-editor/classes/${encodeURIComponent(id)}/backups/${backup}`).then((r) => r.document);

export const planClass = (id: string, document: ClassDocument, renames: Record<string, string>) =>
  api<{ diff: ClassDiff }>(`/class-editor/classes/${encodeURIComponent(id)}/plan`, { method: 'POST', body: json({ document, renames }) }).then((r) => r.diff);

export const previewClass = (id: string, document: ClassDocument) =>
  api<{ schema: ClassSchema }>(`/class-editor/classes/${encodeURIComponent(id)}/preview`, { method: 'POST', body: json({ document }) }).then((r) => r.schema);

export const exportUrl = (apiBase: string, id: string) => `${apiBase}/class-editor/classes/${encodeURIComponent(id)}/export`;

export function useCreateClass() {
  const client = useQueryClient();
  return useMutation({
    mutationFn: (input: { name: string; title: string; id?: string }) =>
      api<{ class: EditorClass }>('/class-editor/classes', { method: 'POST', body: json(input) }).then((r) => r.class),
    onSuccess: () => client.invalidateQueries({ queryKey: ['class-editor'] }),
  });
}

export function useSaveClass(id: string) {
  const client = useQueryClient();
  return useMutation({
    mutationFn: (input: { document: ClassDocument; renames: Record<string, string>; confirm: string[]; reason: 'save' | 'import' | 'restore' }) =>
      api<{ diff: ClassDiff; class: EditorClass }>(`/class-editor/classes/${encodeURIComponent(id)}`, { method: 'PUT', body: json(input) }),
    onSuccess: (r) => {
      client.setQueryData(['class-editor', 'class', id], r.class);
      // grids, detail pages and the menu read the class schema
      client.invalidateQueries({ queryKey: ['class-editor', 'classes'] });
      client.invalidateQueries({ queryKey: ['class-editor', 'backups', id] });
      client.invalidateQueries({ queryKey: ['schema'] });
      client.invalidateQueries({ queryKey: ['menu'] });
    },
  });
}

export function useDeleteClass() {
  const client = useQueryClient();
  return useMutation({
    mutationFn: ({ id, confirm }: { id: string; confirm: string }) =>
      api<{ deleted: boolean }>(`/class-editor/classes/${encodeURIComponent(id)}`, { method: 'DELETE', body: json({ confirm }) }),
    onSuccess: () => {
      client.invalidateQueries({ queryKey: ['class-editor'] });
      client.invalidateQueries({ queryKey: ['menu'] });
    },
  });
}
