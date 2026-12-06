import type { AssetRef } from '../api/types';
import { Empty, isEmpty, optionLabel, registerFieldType, registerRenderer, type CellProps } from './registry';

function Text({ value, i18n }: CellProps) {
  if (isEmpty(value)) return <Empty i18n={i18n} />;
  return (
    <span className="cell-text" title={String(value)}>
      {String(value)}
    </span>
  );
}

registerFieldType(['input', 'textarea', 'email', 'firstname', 'lastname', 'wysiwyg'], { cell: Text });

registerFieldType(['numeric', 'slider'], {
  align: 'right',
  cell: ({ value, field, i18n }) => {
    if (isEmpty(value)) return <Empty i18n={i18n} />;
    const n = Number(value);
    if (Number.isNaN(n)) return <Text value={value} field={field} i18n={i18n} />;
    const digits = field.config?.decimalPrecision ?? undefined;
    return (
      <span className="cell-num">
        {i18n.number(n, digits != null ? { minimumFractionDigits: digits, maximumFractionDigits: digits } : undefined)}
      </span>
    );
  },
});

registerFieldType(['select', 'country', 'language', 'gender'], {
  cell: ({ value, field, i18n }) =>
    isEmpty(value) ? <Empty i18n={i18n} /> : <span className="cell-text">{optionLabel(field, String(value))}</span>,
});

registerFieldType('multiselect', {
  cell: ({ value, field, i18n }) => {
    const list = Array.isArray(value) ? (value as string[]) : [];
    if (!list.length) return <Empty i18n={i18n} />;
    return (
      <span className="chips">
        {list.map((v) => (
          <span key={v} className="chip">
            {optionLabel(field, v)}
          </span>
        ))}
      </span>
    );
  },
});

registerFieldType(['checkbox', 'booleanSelect'], {
  align: 'center',
  cell: ({ value, field, i18n }) => {
    if (value === null || value === undefined) return <Empty i18n={i18n} />;
    const labels = field.config?.labels;
    const label = value ? labels?.yes || i18n.t('value.yes') : labels?.no || i18n.t('value.no');
    return <span className={`pill ${value ? 'pill-on' : 'pill-off'}`}>{label}</span>;
  },
});

registerFieldType(['date', 'datetime'], {
  cell: ({ value, field, i18n }) =>
    isEmpty(value) ? (
      <Empty i18n={i18n} />
    ) : (
      <span className="cell-text">{i18n.date(String(value), field.type === 'datetime')}</span>
    ),
});

function Thumbnail({ value, i18n }: CellProps) {
  const asset = value as AssetRef | null;
  if (!asset) return <span className="thumb thumb-empty" aria-label={i18n.t('value.empty')} />;
  return asset.thumbnail ? (
    <img className="thumb" src={asset.thumbnail} alt={asset.filename} loading="lazy" />
  ) : (
    <span className="thumb thumb-empty" title={asset.filename} />
  );
}

registerFieldType('image', { align: 'center', cell: Thumbnail });

registerFieldType('system.published', {
  cell: ({ value, i18n }) => (
    <span className={`status ${value ? 'status-on' : 'status-off'}`}>
      {value ? i18n.t('value.published') : i18n.t('value.draft')}
    </span>
  ),
});

registerFieldType(['system.key', 'system.path'], { cell: Text });
registerFieldType('system.id', { align: 'right', cell: ({ value }) => <span className="mono">{String(value)}</span> });
registerFieldType('system.user', {
  cell: ({ value, i18n }) => {
    const user = value as { name?: string } | null;
    return user?.name ? <span className="cell-text">{user.name}</span> : <Empty i18n={i18n} />;
  },
});

registerFieldType(['system.datetime'], {
  cell: ({ value, i18n }) => (isEmpty(value) ? <Empty i18n={i18n} /> : <span>{i18n.date(String(value), true)}</span>),
});

// variants a column config can ask for
registerRenderer('thumbnail', { align: 'center', cell: Thumbnail });
registerRenderer('mono', {
  cell: ({ value, i18n }) => (isEmpty(value) ? <Empty i18n={i18n} /> : <span className="mono">{String(value)}</span>),
});
registerRenderer('badge', {
  cell: ({ value, field, i18n }) => {
    if (field.type === 'system.published') {
      return (
        <span className={`status ${value ? 'status-on' : 'status-off'}`}>
          {value ? i18n.t('value.published') : i18n.t('value.draft')}
        </span>
      );
    }
    return isEmpty(value) ? <Empty i18n={i18n} /> : <span className="chip">{optionLabel(field, String(value))}</span>;
  },
});
registerRenderer('chip', {
  cell: ({ value, field, i18n }) =>
    isEmpty(value) ? <Empty i18n={i18n} /> : <span className="chip">{optionLabel(field, String(value))}</span>,
});
registerRenderer('relative', {
  cell: ({ value, i18n }) =>
    isEmpty(value) ? (
      <Empty i18n={i18n} />
    ) : (
      <span title={i18n.date(String(value), true)}>{i18n.relative(String(value))}</span>
    ),
});
