import { useState } from 'react';
import * as Dropdown from '@radix-ui/react-dropdown-menu';
import * as Dialog from '@radix-ui/react-dialog';
import { useApplyTransition } from '../api/hooks';
import type { WorkflowInfo, WorkflowTransition } from '../api/types';
import { useI18n } from '../i18n';
import { Icon } from '../layout/icons';
import { StatusBadge } from '../fields/types';

/** The workflow button: current status on top, then the transitions open right now. */
export function WorkflowMenu({
  objectId,
  workflows,
  disabled,
  onHistory,
}: {
  objectId: number;
  workflows: WorkflowInfo[];
  disabled?: boolean;
  onHistory?: () => void;
}) {
  const { t } = useI18n();
  const apply = useApplyTransition(objectId);
  const [pending, setPending] = useState<{ workflow: string; transition: WorkflowTransition } | null>(null);
  const [note, setNote] = useState('');
  const transitions = workflows.flatMap((w) => w.transitions.map((tr) => ({ workflow: w, transition: tr })));
  const placeLabel = (w: WorkflowInfo, place: string) => w.places.find((p) => p.place === place)?.label ?? place;

  const run = (workflow: string, transition: WorkflowTransition, withNote = '') =>
    apply.mutateAsync({ workflow, transition: transition.name, note: withNote }).then(() => {
      setPending(null);
      setNote('');
    });

  return (
    <>
      <Dropdown.Root>
        <Dropdown.Trigger className="btn" disabled={disabled || apply.isPending} title={disabled ? t('detail.saveFirst') : undefined}>
          <Icon name="workflow" size={15} /> {t('workflow.actions')} <Icon name="chevronDown" size={14} />
        </Dropdown.Trigger>
        <Dropdown.Portal>
          <Dropdown.Content className="menu workflow-menu" align="end" sideOffset={6}>
            {workflows.map((w) => (
              <div key={w.name} className="workflow-menu-head">
                <span className="muted small">{workflows.length > 1 ? w.label : t('workflow.current')}</span>
                {w.places
                  .filter((p) => p.active)
                  .map((p) => (
                    <StatusBadge key={p.place} label={p.label} color={p.color} />
                  ))}
              </div>
            ))}
            {transitions.map(({ workflow, transition }) => (
              <Dropdown.Item
                key={`${workflow.name}-${transition.name}`}
                className="menu-item menu-item-2"
                onSelect={() =>
                  transition.commentEnabled || transition.commentRequired ? setPending({ workflow: workflow.name, transition }) : run(workflow.name, transition).catch(() => undefined)
                }
              >
                <span>{transition.label}</span>
                <span className="muted small">{t('workflow.moveTo', { place: transition.to.map((p) => placeLabel(workflow, p)).join(', ') })}</span>
              </Dropdown.Item>
            ))}
            {!transitions.length && <div className="menu-empty muted small">{t('workflow.noTransitions')}</div>}
            {onHistory && (
              <>
                <Dropdown.Separator className="menu-sep" />
                <Dropdown.Item className="menu-item" onSelect={onHistory}>
                  <Icon name="history" size={15} /> {t('workflow.viewHistory')}
                </Dropdown.Item>
              </>
            )}
          </Dropdown.Content>
        </Dropdown.Portal>
      </Dropdown.Root>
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
