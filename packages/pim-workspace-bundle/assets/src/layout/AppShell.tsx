import { NavLink, Outlet, useLocation } from 'react-router-dom';
import * as Dropdown from '@radix-ui/react-dropdown-menu';
import { bootstrap } from '../bootstrap';
import { useClasses } from '../api/hooks';
import { useI18n } from '../i18n';
import { useDataLocale } from '../useDataLocale';
import logo from '../design/logo-dark.svg';

export function AppShell() {
  const { t, number } = useI18n();
  const classes = useClasses();
  const [locale, setLocale] = useDataLocale();
  const { search } = useLocation();
  const keep = new URLSearchParams(search).get('locale');
  const suffix = keep ? `?locale=${keep}` : '';
  const initials = bootstrap.user.displayName
    .split(/\s+/)
    .map((p) => p[0])
    .join('')
    .slice(0, 2)
    .toUpperCase();

  return (
    <div className="shell">
      <aside className="sidebar">
        <NavLink to={`/${suffix}`} className="brand" aria-label={bootstrap.title}>
          <img src={logo} alt="Catlyn" />
        </NavLink>
        <nav className="nav">
          <div className="nav-heading">{t('app.classes')}</div>
          {classes.isLoading && <div className="nav-skeleton" />}
          {classes.data?.map((c) => (
            <NavLink key={c.id} to={`/classes/${c.name}${suffix}`} className="nav-item">
              {c.icon ? <img className="nav-icon" src={c.icon} alt="" /> : <span className="nav-icon" />}
              <span className="nav-label">{c.title}</span>
              <span className="nav-count">{number(c.count)}</span>
            </NavLink>
          ))}
        </nav>
        <a className="nav-footer" href={bootstrap.adminUrl}>
          ← {t('app.openClassic')}
        </a>
      </aside>

      <div className="main">
        <header className="topbar">
          <div className="topbar-title">{bootstrap.title}</div>
          <div className="topbar-actions">
            <label className="locale">
              <span>{t('app.dataLocale')}</span>
              <select value={locale} onChange={(e) => setLocale(e.target.value)}>
                {bootstrap.locales.map((l) => (
                  <option key={l} value={l}>
                    {l.toUpperCase()}
                  </option>
                ))}
              </select>
            </label>
            <Dropdown.Root>
              <Dropdown.Trigger className="avatar" aria-label={bootstrap.user.displayName}>
                {initials}
              </Dropdown.Trigger>
              <Dropdown.Portal>
                <Dropdown.Content className="menu" align="end" sideOffset={6}>
                  <div className="menu-head">
                    <strong>{bootstrap.user.displayName}</strong>
                    {bootstrap.user.email && <span>{bootstrap.user.email}</span>}
                  </div>
                  <Dropdown.Item className="menu-item" onSelect={() => (window.location.href = bootstrap.adminUrl)}>
                    {t('app.openClassic')}
                  </Dropdown.Item>
                  <Dropdown.Item
                    className="menu-item"
                    onSelect={() => (document.getElementById('vezo-logout') as HTMLFormElement).submit()}
                  >
                    {t('app.logout')}
                  </Dropdown.Item>
                </Dropdown.Content>
              </Dropdown.Portal>
            </Dropdown.Root>
          </div>
        </header>
        <form id="vezo-logout" method="post" action={`${bootstrap.adminUrl}/logout`} hidden>
          <input type="hidden" name="csrfToken" value={bootstrap.csrfToken} />
        </form>
        <main className="content">
          <Outlet />
        </main>
      </div>
    </div>
  );
}
