import { useState } from 'react';
import * as Dropdown from '@radix-ui/react-dropdown-menu';
import * as Dialog from '@radix-ui/react-dialog';
import { useApplyTransition } from '../api/hooks';
import type { WorkflowInfo, WorkflowTransition } from '../api/types';
import { useI18n } from '../i18n';

export function PlaceBadge({ label, color, title }: { label: string; color: string | null; title?: string | null }) {
  return (
    <span className="pill pill-place" style={color ? { background: `${color}1f`, color, borderColor: `${color}55` } : undefined} title={title ?? undefined}>
      {label}
    </span>
  );
}

/** Current places as badges plus a menu with the transitions open right now. */
export function WorkflowMenu({ objectId, workflows, disabled }: { objectId: number; workflows: WorkflowInfo[]; disabled?: boolean }) {
  const { t } = useI18n();
  const apply = useApplyTransition(objectId);
  const [pending, setPending] = useState<{ workflow: string; transition: WorkflowTransition } | null>(null);
  const [note, setNote] = useState('');
  const transitions = workflows.flatMap((w) => w.transitions.map((tr) => ({ workflow: w, transition: tr })));

  const run = (workflow: string, transition: WorkflowTransition, withNote = '') =>
    apply.mutateAsync({ workflow, transition: transition.name, note: withNote }).then(() => {
      setPending(null);
      setNote('');
    });

  return (
    <>
      {workflows.flatMap((w) =>
        w.places.filter((p) => p.active).map((p) => <PlaceBadge key={`${w.name}-${p.place}`} label={p.label} color={p.color} title={`${w.label}: ${p.title ?? p.label}`} />),
      )}
      {transitions.length > 0 && (
        <Dropdown.Root>
          <Dropdown.Trigger className="btn" disabled={disabled || apply.isPending} title={disabled ? t('detail.saveFirst') : undefined}>
            {t('workflow.actions')} ▾
          </Dropdown.Trigger>
          <Dropdown.Portal>
            <Dropdown.Content className="menu" align="end" sideOffset={6}>
              {workflows.length > 1 && <div className="menu-head">{t('workflow.title')}</div>}
              {transitions.map(({ workflow, transition }) => (
                <Dropdown.Item
                  key={`${workflow.name}-${transition.name}`}
                  className="menu-item"
                  onSelect={() =>
                    transition.commentEnabled || transition.commentRequired ? setPending({ workflow: workflow.name, transition }) : run(workflow.name, transition).catch(() => undefined)
                  }
                >
                  {transition.label}
                  {workflows.length > 1 && <span className="muted small"> · {workflow.label}</span>}
                </Dropdown.Item>
              ))}
            </Dropdown.Content>
          </Dropdown.Portal>
        </Dropdown.Root>
      )}
      {apply.isError && !pending && (
        <span className="field-error" role="alert">
          {apply.error.message}
        </span>
      )}
      <Dialog.Root open={!!pending} onOpenChange={(o) => !o && setPending(null)}>
        <Dialog.Portal>
          <Dialog.Overlay className="overlay" />
          <Dialog.Content className="dialog" aria-describedby={undefined}>
            <Dialog.Title className="dialog-title">{pending?.transition.label}</Dialog.Title>
            <label className="field">
              <span>
                {t('workflow.comment')}
                {pending?.transition.commentRequired ? ' *' : ''}
              </span>
              <textarea className="input textarea" rows={4} autoFocus value={note} onChange={(e) => setNote(e.target.value)} />
            </label>
            {apply.isError && <div className="form-error">{apply.error.message}</div>}
            <div className="dialog-actions">
              <button type="button" className="btn" onClick={() => setPending(null)}>
                {t('common.cancel')}
              </button>
              <button
                type="button"
                className="btn btn-primary"
                disabled={apply.isPending || (!!pending?.transition.commentRequired && !note.trim())}
                onClick={() => pending && run(pending.workflow, pending.transition, note).catch(() => undefined)}
              >
                {pending?.transition.label}
              </button>
            </div>
          </Dialog.Content>
        </Dialog.Portal>
      </Dialog.Root>
    </>
  );
}
