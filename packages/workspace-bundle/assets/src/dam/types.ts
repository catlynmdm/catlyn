export interface AssetTile {
  id: number;
  type: string;
  filename: string;
  path: string;
  size: number;
  mimetype: string | null;
  thumbnail: string | null;
  width?: number;
  height?: number;
  modificationDate: number;
  extension: string;
}

export interface AssetFolder {
  id: number;
  name: string;
  path: string;
  hasChildren: boolean;
}

export interface AssetPage {
  assets: AssetTile[];
  total: number;
  folder: { id: number; path: string; crumbs: { id: number; name: string }[] };
  canUpload: boolean;
  types: string[];
}

export type Metadata = Record<'title' | 'alt' | 'copyright', Record<string, string>>;

export interface AssetDetail extends AssetTile {
  preview: string | null;
  creationDate: number;
  parentId: number;
  folder: string;
  versionCount: number;
  dimensions?: { width: number; height: number };
  metadata: Metadata;
  usage: { total: number; items: { id: number; type: string; path: string; className: string | null }[] };
  permissions: { rename: boolean; move: boolean; edit: boolean; delete: boolean };
}

export interface ListParams {
  folder: number;
  q: string;
  type: string;
  sort: 'name' | 'date' | 'type';
  desc: boolean;
}
