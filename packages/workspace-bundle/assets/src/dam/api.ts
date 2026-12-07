import { useInfiniteQuery, useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { api } from '../api/client';
import { bootstrap } from '../bootstrap';
import type { AssetDetail, AssetFolder, AssetPage, AssetTile, ListParams, Metadata } from './types';

const PAGE = 60;
const json = (body: unknown) => JSON.stringify(body);

export function useFolders(parent: number, enabled = true) {
  return useQuery({
    queryKey: ['dam', 'folders', parent],
    queryFn: () => api<{ folders: AssetFolder[] }>('/asset-library/folders', { query: { parent } }).then((r) => r.folders),
    enabled,
  });
}

export function useAssetPages(p: ListParams) {
  return useInfiniteQuery({
    queryKey: ['dam', 'list', p],
    initialPageParam: 0,
    queryFn: ({ pageParam }) =>
      api<AssetPage>('/asset-library', { query: { folder: p.folder, q: p.q, type: p.type, sort: p.sort, desc: p.desc ? 1 : undefined, offset: pageParam, limit: PAGE } }),
    getNextPageParam: (last, all) => {
      const loaded = all.reduce((n, x) => n + x.assets.length, 0);
      return loaded < last.total ? loaded : undefined;
    },
  });
}

export function useAssetDetail(id: number | null) {
  return useQuery({
    queryKey: ['dam', 'asset', id],
    queryFn: () => api<{ asset: AssetDetail }>(`/asset-library/${id}`).then((r) => r.asset),
    enabled: id !== null,
  });
}

export const downloadUrl = (id: number, inline = false) => `${bootstrap.apiBase}/asset-library/${id}/download${inline ? '?inline=1' : ''}`;

/** Everything that shows assets reloads after a change. */
function useChanged() {
  const qc = useQueryClient();
  return () => {
    qc.invalidateQueries({ queryKey: ['dam'] });
    qc.invalidateQueries({ queryKey: ['menu'] });
  };
}

/** Uploads one file at a time with progress, so a big batch never times out. */
export function uploadFile(file: File, folderId: number, onProgress: (share: number) => void): Promise<AssetTile> {
  return new Promise((resolve, reject) => {
    const xhr = new XMLHttpRequest();
    const body = new FormData();
    body.append('file', file);
    body.append('folderId', String(folderId));
    xhr.open('POST', `${bootstrap.apiBase}/asset-library/upload`);
    xhr.setRequestHeader('Accept', 'application/json');
    xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
    xhr.setRequestHeader('x-catlyn-csrf-token', bootstrap.csrfToken);
    xhr.upload.onprogress = (e) => e.lengthComputable && onProgress(e.loaded / e.total);
    xhr.onload = () => {
      let data: { asset?: AssetTile; message?: string; errors?: Record<string, string> } = {};
      try {
        data = JSON.parse(xhr.responseText);
      } catch {
        /* not json */
      }
      if (xhr.status >= 200 && xhr.status < 300 && data.asset) resolve(data.asset);
      else reject(new Error(data.errors?.file ?? data.message ?? xhr.statusText));
    };
    xhr.onerror = () => reject(new Error('Network error'));
    xhr.send(body);
  });
}

export function useUploadsDone() {
  return useChanged();
}

export function useUpdateAsset(id: number) {
  const changed = useChanged();
  const qc = useQueryClient();
  return useMutation({
    mutationFn: (input: { filename?: string; parentId?: number; metadata?: Metadata }) =>
      api<{ asset: AssetDetail }>(`/asset-library/${id}`, { method: 'PATCH', body: json(input) }).then((r) => r.asset),
    onSuccess: (asset) => {
      qc.setQueryData(['dam', 'asset', id], asset);
      changed();
    },
  });
}

export function useReplaceFile(id: number) {
  const changed = useChanged();
  return useMutation({
    mutationFn: (file: File) => {
      const body = new FormData();
      body.append('file', file);
      return api<{ asset: AssetDetail }>(`/asset-library/${id}/file`, { method: 'POST', body }).then((r) => r.asset);
    },
    onSuccess: changed,
  });
}

export function useDeleteAsset() {
  const changed = useChanged();
  return useMutation({
    mutationFn: ({ id, force }: { id: number; force?: boolean }) => api<{ deleted: boolean }>(`/asset-library/${id}`, { method: 'DELETE', body: json({ force }) }),
    onSuccess: changed,
  });
}

export function useBulk() {
  const changed = useChanged();
  return useMutation({
    mutationFn: (input: { action: 'move' | 'delete'; ids: number[]; folderId?: number; force?: boolean }) =>
      api<{ done: number; failed: { id: number; reason: string }[] }>('/asset-library/bulk', { method: 'POST', body: json(input) }),
    onSuccess: changed,
  });
}

export function useFolderActions() {
  const changed = useChanged();
  const create = useMutation({
    mutationFn: (input: { parentId: number; name: string }) =>
      api<{ folder: AssetFolder }>('/asset-library/folders', { method: 'POST', body: json(input) }).then((r) => r.folder),
    onSuccess: changed,
  });
  const update = useMutation({
    mutationFn: ({ id, ...input }: { id: number; name?: string; parentId?: number }) =>
      api<{ folder: AssetFolder }>(`/asset-library/folders/${id}`, { method: 'PATCH', body: json(input) }).then((r) => r.folder),
    onSuccess: changed,
  });
  const remove = useMutation({
    mutationFn: ({ id, confirm }: { id: number; confirm: string }) =>
      api<{ deleted: boolean }>(`/asset-library/folders/${id}`, { method: 'DELETE', body: json({ confirm }) }),
    onSuccess: changed,
  });
  return { create, update, remove };
}
