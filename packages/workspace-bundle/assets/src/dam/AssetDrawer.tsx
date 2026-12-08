import { useEffect, useRef, useState } from 'react';
import { Link } from 'react-router';
import * as Dialog from '@radix-ui/react-dialog';
import { ApiError } from '../api/client';
import { useI18n } from '../i18n';
import { downloadUrl, useAssetDetail, useDeleteAsset, useReplaceFile, useUpdateAsset } from './api';
import { fileSize, iso } from './format';
import { DamIcon, typeIcon } from './icons';
import { useDamText, type DamKey } from './text';
import type { AssetDetail, Metadata } from './types';

const FIELDS = ['title', 'alt', 'copyright'] as const;

/** One asset in a side sheet: preview, metadata per language, where it is used, file actions. */
export function AssetDrawer({ id, toast, onClose }: { id: number; toast: { show: (m: string, warn?: boolean) => void }; onClose: () => void }) {
  const d = useDamText();
  const detail = useAssetDetail(id);
  return (
    <Dialog.Root open onOpenChange={(o) => !o && onClose()}>
      <Dialog.Portal>
        <Dialog.Overlay className="overlay" />
        <Dialog.Content className="dam-drawer" aria-describedby={undefined}>
          <div className="dam-drawer-head">
            <Dialog.Title className="dialog-title">{detail.data?.filename ?? d('detail.title')}</Dialog.Title>
            <Dialog.Close className="icon-btn" aria-label={d('detail.close')}>×</Dialog.Close>
          </div>
          {detail.isLoading && <p className="state">{d('common.loading')}</p>}
          {detail.isError && <p className="banner banner-error">{detail.error.message}</p>}
          {detail.data && <Body asset={detail.data} toast={toast} onClose={onClose} />}
        </Dialog.Content>
      </Dialog.Portal>
    </Dialog.Root>
  );
}

function Body({ asset, toast, onClose }: { asset: AssetDetail; toast: { show: (m: string, warn?: boolean) => void }; onClose: () => void }) {
  const d = useDamText();
  const { date, uiLocale } = useI18n();
  const update = useUpdateAsset(asset.id);
  const replace = useReplaceFile(asset.id);
  const remove = useDeleteAsset();
  const locales = Object.keys(asset.metadata.title ?? {});
  const [locale, setLocale] = useState(locales.includes(uiLocale) ? uiLocale : locales[0] ?? 'en');
  const [meta, setMeta] = useState<Metadata>(asset.metadata);
  const [name, setName] = useState(asset.filename);
  const [confirm, setConfirm] = useState<null | 'plain' | 'inUse'>(null);
  const fileInput = useRef<HTMLInputElement>(null);
  useEffect(() => { setMeta(asset.metadata); setName(asset.filename); }, [asset]);
  const metaDirty = JSON.stringify(meta) !== JSON.stringify(asset.metadata);
  const nameErr = update.error instanceof ApiError ? (update.error.body as { errors?: Record<string, string> } | undefined)?.errors?.name : undefined;

  const del = (force: boolean) => remove.mutate({ id: asset.id, force }, {
    onSuccess: () => { toast.show(d('detail.deleted', { name: asset.filename })); onClose(); },
    onError: (e) => (e instanceof ApiError && e.status === 409 ? setConfirm('inUse') : toast.show(e.message, true)),
  });

  return (
    <div className="dam-drawer-body">
      <div className="dam-preview">
        {asset.type === 'image' && asset.preview ? <img src={asset.preview} alt={meta.alt?.[locale] || ''} />
          : asset.type === 'video' ? <video src={downloadUrl(asset.id, true)} controls preload="metadata" />
          : asset.type === 'audio' ? <audio src={downloadUrl(asset.id, true)} controls />
          : asset.mimetype === 'application/pdf' ? <iframe src={downloadUrl(asset.id, true)} title={asset.filename} />
          : <div className="dam-nopreview"><DamIcon name={typeIcon(asset.type)} size={40} /><span>{d('detail.noPreview')}</span></div>}
      </div>

      <div className="dam-actions">
        <a className="btn btn-sm" href={downloadUrl(asset.id)} download><DamIcon name="download" /> {d('detail.download')}</a>
        <a className="btn btn-sm" href={downloadUrl(asset.id, true)} target="_blank" rel="noreferrer">{d('detail.open')}</a>
        {asset.permissions.edit && (
          <>
            <button type="button" className="btn btn-sm" disabled={replace.isPending} onClick={() => fileInput.current?.click()}><DamIcon name="replace" /> {d('detail.replace')}</button>
            <input ref={fileInput} type="file" hidden aria-hidden tabIndex={-1} onChange={(e) => {
              const f = e.target.files?.[0];
              e.target.value = '';
              if (f) replace.mutate(f, { onSuccess: () => toast.show(d('detail.replaced')), onError: (x) => toast.show(x.message, true) });
            }} />
          </>
        )}
        <span className="grow" />
        {asset.permissions.delete && <button type="button" className="btn btn-sm btn-danger" onClick={() => setConfirm('plain')}>{d('detail.delete')}</button>}
      </div>

      {confirm && (
        <div className="banner banner-warn dam-confirm" role="alertdialog" aria-label={d('detail.delete')}>
          <p>{confirm === 'inUse' ? d('detail.inUse', { name: asset.filename, n: asset.usage.total }) : d('detail.deleteBody', { name: asset.filename })}</p>
          <div className="inline">
            <button type="button" className="btn btn-sm" onClick={() => setConfirm(null)}>{d('common.cancel')}</button>
            <button type="button" className="btn btn-sm btn-danger" disabled={remove.isPending} onClick={() => del(confirm === 'inUse')}>{d('delete')}</button>
          </div>
        </div>
      )}

      <section className="dam-sec">
        <h3 className="dam-h">{d('detail.filename')}</h3>
        <form className="inline" onSubmit={(e) => { e.preventDefault(); update.mutate({ filename: name }, { onSuccess: (a) => toast.show(d('detail.renamed', { name: a.filename })) }); }}>
          <input className="input grow mono" aria-label={d('detail.filename')} value={name} disabled={!asset.permissions.rename} aria-invalid={!!nameErr} onChange={(e) => setName(e.target.value)} />
          {asset.permissions.rename && <button type="submit" className="btn btn-sm" disabled={name === asset.filename || update.isPending}>{d('detail.rename')}</button>}
        </form>
        {nameErr && <span className="form-error">{nameErr}</span>}
      </section>

      <section className="dam-sec">
        <div className="inline">
          <h3 className="dam-h grow">{d('detail.metadata')}</h3>
          <div className="dam-locales" role="tablist" aria-label={d('detail.metadata')}>
            {locales.map((l) => (
              <button key={l} type="button" role="tab" aria-selected={l === locale} className={l === locale ? 'is-on' : ''} onClick={() => setLocale(l)}>{l.toUpperCase()}</button>
            ))}
          </div>
        </div>
        {FIELDS.map((f) => (
          <label key={f} className="field">
            <span>{d(`detail.meta.${f}` as DamKey)} <span className="tag tag-xs">{locale.toUpperCase()}</span></span>
            <input className="input" value={meta[f]?.[locale] ?? ''} disabled={!asset.permissions.edit}
              onChange={(e) => setMeta({ ...meta, [f]: { ...(meta[f] ?? {}), [locale]: e.target.value } })} />
            {f === 'alt' && <small className="muted">{d('detail.altHint')}</small>}
          </label>
        ))}
        {asset.permissions.edit && (
          <div>
            <button type="button" className="btn btn-primary btn-sm" disabled={!metaDirty || update.isPending}
              onClick={() => update.mutate({ metadata: meta }, { onSuccess: () => toast.show(d('detail.saved')), onError: (e) => toast.show(e.message, true) })}>
              {d('detail.save')}
            </button>
          </div>
        )}
      </section>

      <section className="dam-sec">
        <h3 className="dam-h">{d('detail.info')}</h3>
        <dl className="dam-facts">
          <dt>{d('detail.folder')}</dt><dd className="mono">{asset.folder}</dd>
          <dt>{d('detail.mimetype')}</dt><dd>{asset.mimetype ?? '—'}</dd>
          <dt>{d('detail.size')}</dt><dd>{fileSize(asset.size)}</dd>
          {asset.dimensions && <><dt>{d('detail.dimensions')}</dt><dd>{asset.dimensions.width} × {asset.dimensions.height} px</dd></>}
          <dt>{d('detail.created')}</dt><dd>{asset.creationDate ? date(iso(asset.creationDate), true) : '—'}</dd>
          <dt>{d('detail.changed')}</dt><dd>{date(iso(asset.modificationDate), true)}</dd>
          <dt>{d('detail.versions')}</dt><dd>{asset.versionCount}</dd>
        </dl>
      </section>

      <section className="dam-sec">
        <h3 className="dam-h">{d('detail.usage')} <span className="muted">({asset.usage.total})</span></h3>
        {asset.usage.total === 0 && <p className="muted small">{d('detail.unused')}</p>}
        <ul className="dam-usage">
          {asset.usage.items.map((u) => (
            <li key={`${u.type}${u.id}`}>
              {u.type === 'object' && u.className
                ? <Link to={`/classes/${encodeURIComponent(u.className)}/${u.id}`} onClick={onClose}>{u.path}</Link>
                : <span className="mono">{u.path}</span>}
              {u.className && <span className="tag tag-xs">{u.className}</span>}
            </li>
          ))}
        </ul>
        {asset.usage.total > asset.usage.items.length && <p className="muted small">{d('detail.usageMore', { n: asset.usage.total - asset.usage.items.length })}</p>}
      </section>
    </div>
  );
}
