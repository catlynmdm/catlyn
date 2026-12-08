import { useState, type FormEvent } from 'react';
import { Link, useNavigate } from 'react-router';
import * as Dialog from '@radix-ui/react-dialog';
import { Icon } from '../layout/icons';
import { useI18n } from '../i18n';
import { ErrorState } from '../components/States';
import { Glyph, fieldErrors } from '../access/ui';
import { useCreateClass, useEditorClasses } from './api';
import { DefinitionNav } from './DefinitionPages';
import { useClassText } from './text';
import './classes.css';

export function ClassListPage() {
  const { c } = useClassText();
  const { relative, number } = useI18n();
  const classes = useEditorClasses();
  const [q, setQ] = useState('');
  const [creating, setCreating] = useState(false);
  const visible = (classes.data ?? []).filter((x) => !q || `${x.name} ${x.title} ${x.group}`.toLowerCase().includes(q.toLowerCase()));

  return (
    <div className="page ce-page">
      <DefinitionNav />
      <div className="page-head">
        <div>
          <h1>{c('list.title')}</h1>
          <p className="muted">{classes.data ? c('list.subtitle', { n: classes.data.length }) : ' '}</p>
        </div>
        <button type="button" className="btn btn-primary" onClick={() => setCreating(true)}><Glyph name="plus" /> {c('list.create')}</button>
      </div>
      <div className="panel ce-panel">
        <div className="toolbar">
          <div className="searchbox">
            <span className="searchbox-icon"><Icon name="search" size={16} /></span>
            <input className="input" type="search" placeholder={c('list.search')} aria-label={c('list.search')} value={q} onChange={(e) => setQ(e.target.value)} />
          </div>
        </div>
        {classes.isError ? <ErrorState message={classes.error.message} onRetry={() => classes.refetch()} /> : (
          <div className="table-scroll">
            <table className="ce-table">
              <thead>
                <tr>
                  <th scope="col">{c('list.col.name')}</th>
                  <th scope="col">{c('list.col.title')}</th>
                  <th scope="col">{c('list.col.group')}</th>
                  <th scope="col" className="num">{c('list.col.fields')}</th>
                  <th scope="col" className="num">{c('list.col.objects')}</th>
                  <th scope="col">{c('list.col.changed')}</th>
                </tr>
              </thead>
              <tbody>
                {visible.map((x) => (
                  <tr key={x.id}>
                    <td>
                      <Link to={`/class-editor/${encodeURIComponent(x.id)}`} className="ce-classlink">
                        {x.icon ? <img src={x.icon} alt="" width={20} height={20} /> : <Icon name="class" size={18} />}
                        <span className="mono">{x.name}</span>
                      </Link>
                      {!x.writable && <span className="tag tag-xs">{c('list.readonly')}</span>}
                    </td>
                    <td>{x.title}</td>
                    <td className="muted">{x.group}</td>
                    <td className="num">{number(x.fields)}</td>
                    <td className="num">{number(x.objects)}</td>
                    <td className="muted">{x.modificationDate ? relative(new Date(x.modificationDate * 1000).toISOString()) : ''}</td>
                  </tr>
                ))}
              </tbody>
            </table>
            {classes.isLoading && <p className="state">{c('common.loading')}</p>}
            {classes.data && visible.length === 0 && <p className="state">{c('list.empty')}</p>}
          </div>
        )}
      </div>
      {creating && <CreateClassDialog onClose={() => setCreating(false)} />}
    </div>
  );
}

function CreateClassDialog({ onClose }: { onClose: () => void }) {
  const { c } = useClassText();
  const navigate = useNavigate();
  const create = useCreateClass();
  const [name, setName] = useState('');
  const [title, setTitle] = useState('');
  const [id, setId] = useState('');
  const errors = fieldErrors(create.error);
  const submit = (e: FormEvent) => {
    e.preventDefault();
    create.mutate({ name: name.trim(), title: title.trim(), ...(id.trim() ? { id: id.trim() } : {}) }, {
      onSuccess: (r) => navigate(`/class-editor/${encodeURIComponent(r.document.id)}`),
    });
  };
  return (
    <Dialog.Root open onOpenChange={(o) => !o && onClose()}>
      <Dialog.Portal>
        <Dialog.Overlay className="overlay" />
        <Dialog.Content className="dialog dialog-sm" aria-describedby={undefined}>
          <form className="stack" onSubmit={submit}>
            <Dialog.Title className="dialog-title">{c('create.title')}</Dialog.Title>
            <label className="field">
              <span>{c('create.name')}</span>
              <input className="input mono" required autoFocus pattern="[A-Za-z][A-Za-z0-9_]*" value={name} onChange={(e) => setName(e.target.value)} aria-invalid={!!errors.name} />
              <small className="muted">{c('create.nameHint')}</small>
              {errors.name && <span className="form-error">{errors.name}</span>}
            </label>
            <label className="field">
              <span>{c('create.label')}</span>
              <input className="input" value={title} onChange={(e) => setTitle(e.target.value)} />
            </label>
            <label className="field">
              <span>{c('create.id')}</span>
              <input className="input mono" pattern="[A-Za-z0-9_]{1,20}" value={id} onChange={(e) => setId(e.target.value)} aria-invalid={!!errors.id} />
              <small className="muted">{c('create.idHint')}</small>
              {errors.id && <span className="form-error">{errors.id}</span>}
            </label>
            {create.isError && !errors.name && !errors.id && <div className="form-error" role="alert">{create.error.message}</div>}
            <div className="dialog-actions">
              <button type="button" className="btn" onClick={onClose}>{c('common.cancel')}</button>
              <button type="submit" className="btn btn-primary" disabled={create.isPending}>{c('create.action')}</button>
            </div>
          </form>
        </Dialog.Content>
      </Dialog.Portal>
    </Dialog.Root>
  );
}
