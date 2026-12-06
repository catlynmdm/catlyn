import { useEffect, useMemo, useState } from 'react';
import * as Dialog from '@radix-ui/react-dialog';
import { useQueries } from '@tanstack/react-query';
import { useNavigate } from 'react-router-dom';
import { api } from '../api/client';
import { listingQuery, useClasses } from '../api/hooks';
import type { ClassConfig, ClassSchema } from '../api/types';
import { useI18n } from '../i18n';

const PER_CLASS = 5;
const MAX_CLASSES = 6;

interface Entry {
  key: string;
  title: string;
  sub?: string;
  kind: string;
  go: () => void;
}

/** Ctrl/Cmd+K: jump to a class or find records across classes by their search fields. */
export function CommandPalette({ locale }: { locale: string }) {
  const { t } = useI18n();
  const navigate = useNavigate();
  const [open, setOpen] = useState(false);
  const [q, setQ] = useState('');
  const [term, setTerm] = useState('');
  const [active, setActive] = useState(0);
  const classes = useClasses();

  useEffect(() => {
    const onKey = (e: KeyboardEvent) => {
      if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') {
        e.preventDefault();
        setOpen((o) => !o);
      }
    };
    window.addEventListener('keydown', onKey);
    return () => window.removeEventListener('keydown', onKey);
  }, []);

  useEffect(() => {
    const id = window.setTimeout(() => setTerm(q.trim()), 250);
    return () => window.clearTimeout(id);
  }, [q]);

  const searchable = (classes.data ?? []).filter((c) => c.count > 0).slice(0, MAX_CLASSES);
  const schemas = useQueries({
    queries: searchable.map((c) => ({
      queryKey: ['schema', c.name],
      queryFn: () => api<{ schema: ClassSchema; config: ClassConfig }>(`/classes/${encodeURIComponent(c.name)}/schema`),
      enabled: open,
      staleTime: 5 * 60_000,
    })),
  });
  const results = useQueries({
    queries: searchable.map((c) => ({
      queryKey: ['palette', c.name, term, locale],
      queryFn: () => listingQuery(c.name, { page: 1, pageSize: PER_CLASS, locale, q: term, fields: ['@key'] }),
      enabled: open && term.length > 1,
      staleTime: 30_000,
    })),
  });

  const close = () => {
    setOpen(false);
    setQ('');
  };

  const entries = useMemo<Entry[]>(() => {
    const out: Entry[] = [];
    const needle = q.trim().toLowerCase();
    (classes.data ?? [])
      .filter((c) => !needle || c.title.toLowerCase().includes(needle))
      .forEach((c) =>
        out.push({ key: `c-${c.id}`, title: c.title, kind: t('palette.class'), go: () => navigate(`/classes/${c.name}`) }),
      );
    if (term.length > 1) {
      searchable.forEach((c, i) => {
        const config = schemas[i]?.data?.config;
        const items = results[i]?.data?.items ?? [];
        items.forEach((item) => {
          const title = config?.grid.titleField ? item.values[config.grid.titleField] : null;
          const ident = config?.grid.identifierField ? item.values[config.grid.identifierField] : null;
          const lookup = String(ident ?? item.key);
          out.push({
            key: `o-${item.id}`,
            title: String(title ?? item.key),
            sub: [ident, item.path + item.key].filter(Boolean).join(' · '),
            kind: c.title,
            go: () => navigate(`/classes/${c.name}?q=${encodeURIComponent(lookup)}`),
          });
        });
        if ((results[i]?.data?.total ?? 0) > items.length) {
          out.push({
            key: `all-${c.id}`,
            title: t('palette.allIn', { term, cls: c.title, count: results[i]!.data!.total }),
            kind: c.title,
            go: () => navigate(`/classes/${c.name}?q=${encodeURIComponent(term)}`),
          });
        }
      });
    }
    return out;
  }, [classes.data, q, term, results, schemas, searchable, navigate, t]);

  useEffect(() => setActive(0), [term, q]);
  const loading = results.some((r) => r.isFetching);

  return (
    <Dialog.Root open={open} onOpenChange={(o) => (o ? setOpen(true) : close())}>
      <Dialog.Portal>
        <Dialog.Overlay className="overlay" />
        <Dialog.Content className="dialog palette" aria-describedby={undefined}>
          <Dialog.Title className="sr-only">{t('palette.title')}</Dialog.Title>
          <input
            className="palette-input"
            autoFocus
            placeholder={t('palette.placeholder')}
            value={q}
            role="combobox"
            aria-expanded
            aria-controls="palette-list"
            aria-activedescendant={entries[active] ? `pal-${entries[active].key}` : undefined}
            onChange={(e) => setQ(e.target.value)}
            onKeyDown={(e) => {
              if (e.key === 'ArrowDown') {
                e.preventDefault();
                setActive((a) => Math.min(entries.length - 1, a + 1));
              } else if (e.key === 'ArrowUp') {
                e.preventDefault();
                setActive((a) => Math.max(0, a - 1));
              } else if (e.key === 'Enter' && entries[active]) {
                entries[active].go();
                close();
              }
            }}
          />
          <ul className="palette-list" id="palette-list" role="listbox">
            {entries.map((e, i) => (
              <li
                key={e.key}
                id={`pal-${e.key}`}
                role="option"
                aria-selected={i === active}
                className={i === active ? 'is-active' : undefined}
                onMouseEnter={() => setActive(i)}
                onClick={() => {
                  e.go();
                  close();
                }}
              >
                <span className="palette-main">
                  <span className="palette-title">{e.title}</span>
                  {e.sub && <span className="palette-sub">{e.sub}</span>}
                </span>
                <span className="palette-kind">{e.kind}</span>
              </li>
            ))}
            {!entries.length && !loading && <li className="palette-empty">{t('palette.none')}</li>}
            {loading && <li className="palette-empty">{t('list.loading')}</li>}
          </ul>
          <div className="palette-foot muted">{t('palette.hint')}</div>
        </Dialog.Content>
      </Dialog.Portal>
    </Dialog.Root>
  );
}
