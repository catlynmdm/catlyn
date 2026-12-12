import { Link } from 'react-router';
import { bootstrap } from '../bootstrap';
import { useChannels, useMenu, useWidgetData } from '../api/hooks';
import type { ClassSummary, DashboardWidget } from '../api/types';
import { useI18n } from '../i18n';
import type { MessageKey } from '../i18n/messages';
import { CompletenessRing } from '../components/CompletenessRing';
import { Icon, MenuIcon } from '../layout/icons';
import { useLabel } from '../layout/Sidebar';

interface Quality {
  completeness: { average: number; below: number; threshold: number; channel: string } | null;
  missingImage: { count: number; fieldTitle: string } | null;
  awaitingReview: { count: number; places: { label: string }[] } | null;
}

function greeting(): MessageKey {
  const hour = new Date().getHours();
  return hour < 12 ? 'dashboard.hero.morning' : hour < 18 ? 'dashboard.hero.afternoon' : 'dashboard.hero.evening';
}

/** Greeting, the state of the main class and shortcuts to the pages this user has. */
export function DashboardHero({ cls, locale, channel }: { cls: ClassSummary; locale: string; channel: string | null }) {
  const { t, number } = useI18n();
  const label = useLabel();
  const menu = useMenu();
  const channels = useChannels();
  const scope: DashboardWidget = { id: 'hero', type: 'quality', title: null, class: cls.name, range: 'all', from: null, to: null, size: 1, options: {} };
  const quality = useWidgetData<Quality>(scope, locale, channel).data;

  const score = quality?.completeness ?? null;
  const channelName = channels.data?.find((c) => c.code === score?.channel)?.name ?? score?.channel ?? '';
  const facts = quality
    ? [
        quality.awaitingReview && { key: 'review', count: quality.awaitingReview.count, text: t('dashboard.hero.review') },
        score && { key: 'below', count: score.below, text: t('dashboard.hero.below', { threshold: score.threshold }) },
        quality.missingImage && { key: 'image', count: quality.missingImage.count, text: t('dashboard.hero.missing', { field: quality.missingImage.fieldTitle }) },
      ].filter((f): f is { key: string; count: number; text: string } => !!f)
    : [];

  const items = (menu.data ?? []).flatMap((section) => section.items.map((item) => ({ ...item, section: section.id })));
  const has = (path: string) => items.some((item) => item.path === path);
  const actions = [
    { key: 'create', to: `/classes/${cls.name}/new?locale=${locale}`, icon: <Icon name="plus" />, title: t('list.create', { name: cls.title }), text: t('dashboard.action.create') },
    has('/assets') && { key: 'assets', to: '/assets', icon: <Icon name="upload" />, title: t('dashboard.action.assets'), text: t('dashboard.action.assetsText') },
    has('/reports') && { key: 'reports', to: '/reports', icon: <Icon name="report" />, title: t('dashboard.action.reports'), text: t('dashboard.action.reportsText') },
    // apps that are switched on; one that is only shown in a demo is not a shortcut
    ...items
      .filter((item) => item.section === 'apps' && item.path?.startsWith('/apps/open/') && item.tag !== 'demo')
      .map((item) => ({ key: item.id, to: item.path!, icon: <MenuIcon icon={item.icon} />, title: label(item.label), text: t('dashboard.action.app') })),
  ]
    .filter((a): a is { key: string; to: string; icon: React.ReactElement; title: string; text: string } => !!a)
    .slice(0, 4);

  return (
    <>
      <section className="hero">
        <div className="hero-text">
          <p className="hero-eyebrow">{t(greeting(), { name: bootstrap.user.displayName || bootstrap.user.name })}</p>
          <h1>
            {score
              ? t('dashboard.hero.headline', { name: cls.title, percent: number(score.average / 100, { style: 'percent' }), channel: channelName })
              : t('dashboard.hero.plain', { count: number(cls.count), name: cls.title })}
          </h1>
          {facts.length > 0 && (
            <ul className="hero-facts">
              {facts.map((f) => (
                <li key={f.key} className={f.count ? 'is-open' : undefined}>
                  <strong>{number(f.count)}</strong> {f.text}
                </li>
              ))}
            </ul>
          )}
        </div>
        {score && (
          <div className="hero-score">
            <CompletenessRing score={score.average} size={104} label={t('dashboard.hero.score')} />
            <div>
              <div className="hero-score-label">{t('dashboard.hero.score')}</div>
              <div className="hero-score-sub">
                {channelName} · {locale.toUpperCase()}
              </div>
            </div>
          </div>
        )}
      </section>

      <nav className="quick" aria-label={t('dashboard.action.label')}>
        {actions.map((a) => (
          <Link key={a.key} to={a.to} className="quick-item">
            <span className="quick-icon" aria-hidden>
              {a.icon}
            </span>
            <span className="quick-text">
              <strong>{a.title}</strong>
              <span>{a.text}</span>
            </span>
            <Icon name="arrowRight" size={16} />
          </Link>
        ))}
      </nav>
    </>
  );
}
