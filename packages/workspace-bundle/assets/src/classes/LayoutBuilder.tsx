import { useMemo, useRef, useState } from 'react';
import {
  DndContext,
  DragOverlay,
  KeyboardSensor,
  PointerSensor,
  useDraggable,
  useDroppable,
  useSensor,
  useSensors,
  type DragEndEvent,
  type DragMoveEvent,
  type DragStartEvent,
} from '@dnd-kit/core';
import { Icon } from '../layout/icons';
import { Confirm, Glyph } from '../access/ui';
import { NodeSettings } from './NodeSettings';
import { useClassText, type ClassKey } from './text';
import { canContain, duplicate, find, flatten, insert, move, newNode, parentOf, paths, remove, shift, update, type FlatRow } from './tree';
import type { EditNode, TypeInfo } from './types';

type Drop = { rowId: string; pos: 'before' | 'after' | 'inside' };

interface Props {
  root: EditNode;
  types: TypeInfo[];
  classes: { id: string; name: string }[];
  errors: Record<string, string>;
  disabled: boolean;
  onChange: (root: EditNode) => void;
}

const GROUP_ORDER = ['layout', 'text', 'number', 'date', 'select', 'media', 'relation', 'structured', 'geo', 'other'];

export function LayoutBuilder({ root, types, classes, errors, disabled, onChange }: Props) {
  const { c, typeName } = useClassText();
  const byType = useMemo(() => new Map(types.map((t) => [t.type, t])), [types]);
  const [selected, setSelected] = useState<string>(root._id);
  const [collapsed, setCollapsed] = useState<Set<string>>(new Set());
  const [drop, setDrop] = useState<Drop | null>(null);
  const [dragging, setDragging] = useState<string | null>(null);
  const [notice, setNotice] = useState<string | null>(null);
  const [deleting, setDeleting] = useState<EditNode | null>(null);
  const pointer = useRef(0);

  const rows = flatten(root, collapsed);
  const pathMap = useMemo(() => paths(root), [root]);
  const selectedNode = find(root, selected) ?? root;
  const sensors = useSensors(useSensor(PointerSensor, { activationConstraint: { distance: 4 } }), useSensor(KeyboardSensor));
  const errorIn = (node: EditNode) => {
    const p = pathMap.get(node._id);
    // its own keys (layout.0.2.name), not those of its children (layout.0.2.1.name)
    return !!p && Object.keys(errors).some((k) => k.startsWith(`${p}.`) && !/^\d/.test(k.slice(p.length + 1)));
  };

  /** Where a dragged node or a new type would go for a drop target, or null when it may not. */
  const resolve = (target: Drop, child: { datatype: 'data' | 'layout'; fieldtype: string }): { parentId: string; index: number } | null => {
    const row = rows.find((r) => r.node._id === target.rowId);
    if (!row) return null;
    if (target.pos === 'inside' || row.parentId === null) {
      return canContain(row.node, child, byType, row.parentId === null) ? { parentId: row.node._id, index: row.node.children?.length ?? 0 } : null;
    }
    const parent = find(root, row.parentId)!;
    return canContain(parent, child, byType, parent._id === root._id) ? { parentId: parent._id, index: row.index + (target.pos === 'after' ? 1 : 0) } : null;
  };

  const add = (type: TypeInfo, at?: { parentId: string; index: number }) => {
    const node = newNode(type, root, typeName(type.type));
    let target = at;
    if (!target) {
      // into the selected container, else after the selected node
      const sel = selectedNode;
      if (canContain(sel, node, byType, sel._id === root._id)) target = { parentId: sel._id, index: sel.children?.length ?? 0 };
      else {
        const parent = parentOf(root, sel._id);
        if (parent && canContain(parent, node, byType, parent._id === root._id)) target = { parentId: parent._id, index: (parent.children ?? []).findIndex((x) => x._id === sel._id) + 1 };
      }
    }
    if (!target) {
      setNotice(c('palette.cannot', { type: typeName(type.type), target: selectedNode === root ? c('tree.root') : String(selectedNode.title || selectedNode.name) }));
      return;
    }
    setNotice(null);
    onChange(insert(root, target.parentId, target.index, node));
    setCollapsed((s) => { const n = new Set(s); n.delete(target!.parentId); return n; });
    setSelected(node._id);
  };

  const onDragStart = (e: DragStartEvent) => {
    setDragging(String(e.active.id));
    pointer.current = (e.activatorEvent as PointerEvent).clientY ?? 0;
  };
  const onDragMove = (e: DragMoveEvent) => {
    const over = e.over;
    if (!over) return setDrop(null);
    const y = pointer.current + e.delta.y;
    const rect = over.rect;
    const rel = (y - rect.top) / Math.max(1, rect.height);
    const rowId = String(over.id).replace(/^row:/, '');
    const node = find(root, rowId);
    const container = !!node && (node._id === root._id || !!byType.get(node.fieldtype)?.container);
    setDrop({ rowId, pos: container && rel > 0.25 && rel < 0.75 ? 'inside' : rel < 0.5 ? 'before' : 'after' });
  };
  const onDragEnd = (e: DragEndEvent) => {
    const id = String(e.active.id);
    const target = drop;
    setDragging(null);
    setDrop(null);
    if (!target || !e.over) return;
    if (id.startsWith('type:')) {
      const type = byType.get(id.slice(5));
      if (!type) return;
      const at = resolve(target, { datatype: type.kind, fieldtype: type.type });
      if (at) add(type, at);
      else setNotice(c('palette.cannot', { type: typeName(type.type), target: String(find(root, target.rowId)?.title ?? '') }));
      return;
    }
    const nodeId = id.replace(/^node:/, '');
    const node = find(root, nodeId);
    if (!node || nodeId === target.rowId) return;
    const at = resolve(target, node);
    if (at) onChange(move(root, nodeId, at.parentId, at.index, byType));
  };

  const savedInside = (n: EditNode): string[] => [...(n._origin ? [n._origin] : []), ...(n.children ?? []).flatMap(savedInside)];
  const askDelete = (n: EditNode) => (savedInside(n).length ? setDeleting(n) : doDelete(n));
  const doDelete = (n: EditNode) => {
    const parent = parentOf(root, n._id);
    onChange(remove(root, n._id));
    setSelected(parent?._id ?? root._id);
    setDeleting(null);
  };

  const label = (n: EditNode) => (n._id === root._id ? c('tree.root') : String(n.title || n.name || typeName(n.fieldtype)));

  return (
    <DndContext sensors={sensors} onDragStart={onDragStart} onDragMove={onDragMove} onDragEnd={onDragEnd} onDragCancel={() => { setDragging(null); setDrop(null); }}>
      <div className="ce-builder">
        <Palette types={types} disabled={disabled} onAdd={(t) => add(t)} />

        <section className="ce-tree" aria-label={c('tree.title')}>
          <h2 className="ce-h">{c('tree.title')}</h2>
          {notice && <p className="notice ce-warn" role="status">{notice}</p>}
          <ul className="ce-rows" role="tree" aria-label={c('tree.title')}>
            {rows.map((row) => (
              <TreeRow key={row.node._id} row={row} label={label(row.node)} root={root} byType={byType} selected={selected === row.node._id}
                collapsed={collapsed.has(row.node._id)} drop={drop?.rowId === row.node._id ? drop.pos : null} hasError={errorIn(row.node)} disabled={disabled}
                onSelect={() => setSelected(row.node._id)}
                onToggle={() => setCollapsed((s) => { const n = new Set(s); if (n.has(row.node._id)) n.delete(row.node._id); else n.add(row.node._id); return n; })}
                onShift={(d) => onChange(shift(root, row.node._id, d))}
                onDuplicate={() => {
                  const parent = parentOf(root, row.node._id)!;
                  const copy = duplicate(row.node, root);
                  onChange(insert(root, parent._id, row.index + 1, copy));
                  setSelected(copy._id);
                }}
                onDelete={() => askDelete(row.node)} />
            ))}
          </ul>
          {(root.children ?? []).length === 0 && <p className="state">{c('tree.empty')}</p>}
        </section>

        <section className="ce-side" aria-label={c('settings.heading')}>
          <h2 className="ce-h">{c('settings.heading')}</h2>
          {selectedNode._id === root._id ? (
            <p className="muted">{c('settings.none')}</p>
          ) : (
            <NodeSettings key={selectedNode._id} node={selectedNode} type={byType.get(selectedNode.fieldtype)} classes={classes} errors={errors}
              path={pathMap.get(selectedNode._id) ?? ''} disabled={disabled} onChange={(patch) => onChange(update(root, selectedNode._id, patch))} />
          )}
        </section>
      </div>
      <DragOverlay>{dragging ? <div className="ce-ghost">{dragging.startsWith('type:') ? typeName(dragging.slice(5)) : label(find(root, dragging.slice(5)) ?? root)}</div> : null}</DragOverlay>
      <Confirm open={!!deleting} danger title={c('tree.deleteTitle', { name: deleting ? label(deleting) : '' })} action={c('tree.delete')}
        body={deleting ? c('tree.deleteBody', { fields: savedInside(deleting).join(', ') }) : ''}
        onClose={() => setDeleting(null)} onConfirm={() => deleting && doDelete(deleting)} />
    </DndContext>
  );
}

function Palette({ types, disabled, onAdd }: { types: TypeInfo[]; disabled: boolean; onAdd: (t: TypeInfo) => void }) {
  const { c, typeName } = useClassText();
  const [q, setQ] = useState('');
  const visible = types.filter((t) => !q || `${t.type} ${typeName(t.type)}`.toLowerCase().includes(q.toLowerCase()));
  const groups = GROUP_ORDER.map((g) => [g, visible.filter((t) => t.group === g)] as const).filter(([, list]) => list.length);
  return (
    <section className="ce-palette" aria-label={c('palette.title')}>
      <h2 className="ce-h">{c('palette.title')}</h2>
      <input className="input input-sm" type="search" placeholder={c('palette.search')} aria-label={c('palette.search')} value={q} onChange={(e) => setQ(e.target.value)} />
      <p className="muted small">{c('palette.hint')}</p>
      {groups.map(([g, list]) => (
        <div key={g} className="ce-pgroup">
          <h3 className="ce-pgroup-title">{c(`palette.group.${g}` as ClassKey)}</h3>
          <ul>
            {list.map((t) => <PaletteItem key={t.type} type={t} label={typeName(t.type)} disabled={disabled} onAdd={() => onAdd(t)} />)}
          </ul>
        </div>
      ))}
    </section>
  );
}

function PaletteItem({ type, label, disabled, onAdd }: { type: TypeInfo; label: string; disabled: boolean; onAdd: () => void }) {
  const { attributes, listeners, setNodeRef } = useDraggable({ id: `type:${type.type}`, disabled });
  return (
    <li>
      <button ref={setNodeRef} type="button" className={`ce-pitem is-${type.kind}`} disabled={disabled} onClick={onAdd} {...listeners} {...attributes}
        title={type.type}>
        <Glyph name="plus" size={12} /> {label}
      </button>
    </li>
  );
}

function TreeRow({ row, label, root, byType, selected, collapsed, drop, hasError, disabled, onSelect, onToggle, onShift, onDuplicate, onDelete }: {
  row: FlatRow; label: string; root: EditNode; byType: Map<string, TypeInfo>; selected: boolean; collapsed: boolean;
  drop: Drop['pos'] | null; hasError: boolean; disabled: boolean;
  onSelect: () => void; onToggle: () => void; onShift: (d: -1 | 1) => void; onDuplicate: () => void; onDelete: () => void;
}) {
  const { c, typeName } = useClassText();
  const n = row.node;
  const isRoot = row.parentId === null;
  const container = isRoot || !!byType.get(n.fieldtype)?.container;
  const drag = useDraggable({ id: `node:${n._id}`, disabled: disabled || isRoot });
  const dropZone = useDroppable({ id: `row:${n._id}` });
  const siblings = isRoot ? [] : find(root, row.parentId!)?.children ?? [];
  const isNew = n.datatype === 'data' && n.fieldtype !== 'localizedfields' && !n._origin;
  const renamed = !!n._origin && n._origin !== n.name;

  return (
    <li role="treeitem" aria-selected={selected} aria-expanded={container ? !collapsed : undefined} aria-level={row.depth + 1}
      className={`ce-row${selected ? ' is-on' : ''}${drop ? ` drop-${drop}` : ''}${drag.isDragging ? ' is-dragging' : ''}${hasError ? ' has-error' : ''}`}
      ref={dropZone.setNodeRef} style={{ paddingLeft: 8 + row.depth * 18 }}>
      {container && !isRoot ? (
        <button type="button" className="icon-btn ce-toggle" aria-label={c(collapsed ? 'tree.expand' : 'tree.collapse', { name: label })} onClick={onToggle}>
          <Icon name={collapsed ? 'chevronRight' : 'chevronDown'} size={14} />
        </button>
      ) : <span className="ce-toggle" />}
      <button type="button" className="ce-row-main" onClick={onSelect} ref={drag.setNodeRef} {...drag.listeners} {...drag.attributes}>
        <span className={`ce-kind is-${n.datatype}`} aria-hidden>{n.datatype === 'layout' ? '▤' : '•'}</span>
        <span className="ce-row-label">{label}</span>
        {!isRoot && n.datatype === 'data' && n.name && <code className="ce-row-name">{String(n.name)}</code>}
        {!isRoot && <span className="ce-row-type">{typeName(n.fieldtype)}</span>}
        {isNew && <span className="tag tag-xs ce-new">{c('tree.new')}</span>}
        {renamed && <span className="tag tag-xs ce-renamed">{c('tree.renamed')}</span>}
        {hasError && <span className="ce-err" title={c('tree.hasError')}><Icon name="alert" size={14} /><span className="sr-only">{c('tree.hasError')}</span></span>}
      </button>
      {!isRoot && !disabled && (
        <span className="ce-row-actions">
          <button type="button" className="icon-btn" aria-label={`${c('tree.up')}: ${label}`} disabled={row.index === 0} onClick={() => onShift(-1)}>↑</button>
          <button type="button" className="icon-btn" aria-label={`${c('tree.down')}: ${label}`} disabled={row.index >= siblings.length - 1} onClick={() => onShift(1)}>↓</button>
          <button type="button" className="icon-btn" aria-label={`${c('tree.duplicate')}: ${label}`} onClick={onDuplicate}><Glyph name="copy" size={14} /></button>
          <button type="button" className="icon-btn icon-danger" aria-label={`${c('tree.delete')}: ${label}`} onClick={onDelete}><Glyph name="bin" size={14} /></button>
        </span>
      )}
    </li>
  );
}
