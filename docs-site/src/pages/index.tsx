import type {ReactNode} from 'react';
import clsx from 'clsx';
import Link from '@docusaurus/Link';
import Layout from '@theme/Layout';
import CodeBlock from '@theme/CodeBlock';
import useBaseUrl from '@docusaurus/useBaseUrl';
import styles from './index.module.css';

const icon = {
  model: 'M4 6h16M4 12h16M4 18h10M17 16l3 3-3 3',
  grid: 'M3 4h18v16H3zM3 9h18M9 9v11',
  bulk: 'M4 7h10M4 12h10M4 17h6M17 14l2 2 4-4',
  ring: 'M12 3a9 9 0 1 0 9 9M12 7a5 5 0 1 0 5 5',
  lock: 'M6 11h12v9H6zM8.5 11V8a3.5 3.5 0 0 1 7 0v3',
  plug: 'M9 3v5M15 3v5M6 8h12v3a6 6 0 0 1-12 0zM12 17v4',
};

function Icon({d}: {d: string}) {
  return (
    <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" strokeWidth="1.8" strokeLinecap="round" strokeLinejoin="round" aria-hidden="true">
      <path d={d} />
    </svg>
  );
}

const features: {icon: string; title: string; text: string; to: string}[] = [
  {icon: icon.model, title: 'Model any data', text: 'Build classes with localized fields, bricks, collections and classification stores. Every screen follows from the model.', to: '/docs/data-model'},
  {icon: icon.grid, title: 'Lists that fit the team', text: 'Column groups, second lines, inline filters, saved views and links that keep their filters.', to: '/docs/workspace/object-lists'},
  {icon: icon.bulk, title: 'Change thousands at once', text: 'Bulk edit, publish, workflow transitions and exports run as background jobs with progress and a problem list.', to: '/docs/workspace/bulk-actions'},
  {icon: icon.ring, title: 'Completeness per channel', text: 'Rules per channel and language show what is missing before data goes out, as a score you can sort and filter by.', to: '/docs/workspace/class-settings#completeness'},
  {icon: icon.lock, title: 'Rights down to the folder', text: 'Roles, folder rights, language rights and custom layouts apply in every list, search and export.', to: '/docs/administration/users-and-permissions'},
  {icon: icon.plug, title: 'Open to extend', text: 'Add field types, filter widgets, dashboard widgets and menu entries, or use the documented JSON API.', to: '/docs/extending'},
];

const tour: {shot: string; title: string; text: ReactNode; to: string; link: string}[] = [
  {
    shot: 'filters',
    title: 'Find the right products fast',
    text: 'Filters sit in one row above the grid and edit in place. Category trees, ranges, dates, users and workflow states are applied on the server, so the list only ever loads one page.',
    to: '/docs/workspace/filters-and-search',
    link: 'Filters and search',
  },
  {
    shot: 'quick-search',
    title: 'One search for everything',
    text: (
      <>
        Press <kbd>Ctrl</kbd>+<kbd>K</kbd> to search every class, asset and document at once, using each class's own search fields and the user's rights.
      </>
    ),
    to: '/docs/workspace/filters-and-search#quick-search-ctrlk',
    link: 'Quick search',
  },
  {
    shot: 'bulk-edit',
    title: 'Bulk edit with a paper trail',
    text: 'Set, add, remove or clear values on a whole selection. Each change is a new version with your note, and anything that fails validation is listed rather than lost.',
    to: '/docs/workspace/bulk-actions',
    link: 'Bulk actions',
  },
  {
    shot: 'class-settings',
    title: 'Configured in the browser',
    text: 'Columns, groups, filters, search fields, detail sections and completeness rules are set per class in the workspace. No YAML, no deploy.',
    to: '/docs/workspace/class-settings',
    link: 'Class settings',
  },
  {
    shot: 'dashboard',
    title: 'A dashboard per person',
    text: 'Totals, new objects per day, data quality, workflow status and recent changes, each scoped to a class and a date range.',
    to: '/docs/workspace/dashboard',
    link: 'Dashboard',
  },
];

const install = `git clone https://github.com/catlynmdm/catlyn.git && cd catlyn
docker compose up -d --build
docker compose exec php composer install
docker compose exec php vendor/bin/catlyn-install
docker compose exec php bin/console catlyn:bundle:install CatlynWorkspaceBundle
docker compose exec php bin/console catlyn:workspace:demo`;

function Screenshot({name, alt, className}: {name: string; alt: string; className?: string}) {
  return (
    <div className={clsx(styles.frame, className)}>
      <div className={styles.frameBar} aria-hidden="true">
        <span />
        <span />
        <span />
      </div>
      <img src={useBaseUrl(`/img/screenshots/${name}.webp`)} alt={alt} width={1440} height={900} loading={name === 'product-list' ? 'eager' : 'lazy'} />
    </div>
  );
}

export default function Home(): ReactNode {
  return (
    <Layout title="Open-source PIM, MDM and DAM" description="Catlyn documentation: install Catlyn, use the product workspace, manage permissions and extend the platform.">
      <header className={styles.hero}>
        <div className={styles.glow} aria-hidden="true" />
        <div className={clsx('container', styles.heroInner)}>
          <p className={styles.eyebrow}>Open-source PIM · MDM · DAM</p>
          <h1 className={styles.title}>
            One platform.
            <br />
            <span className={styles.gradient}>Every product.</span>
          </h1>
          <p className={styles.lead}>
            Catlyn keeps product data, assets and content in one place, with a fast workspace for the people who maintain them every day. GPLv3, with no enterprise edition.
          </p>
          <div className={styles.actions}>
            <Link className={clsx('button button--lg', styles.primary)} to="/docs/getting-started/install-docker">
              Get started
            </Link>
            <Link className={clsx('button button--lg', styles.ghost)} to="/docs/workspace/overview">
              Explore the workspace
            </Link>
          </div>
          <ul className={styles.facts}>
            <li>Any data class</li>
            <li>PHP 8.5 · Symfony 7.4 LTS</li>
            <li>MySQL or MariaDB</li>
          </ul>
        </div>
        <div className={clsx('container', styles.heroShot)}>
          <Screenshot name="product-list" alt="The Catlyn workspace: the Product list with filters, column groups, completeness rings and row actions" />
        </div>
      </header>

      <main>
        <section className={clsx('container', styles.section)}>
          <h2 className={styles.sectionTitle}>Built for the people who own product data</h2>
          <p className={styles.sectionLead}>Modellers shape the data in the admin UI. Everyone else works in the workspace, and both see the same objects, versions and rights.</p>
          <div className={styles.features}>
            {features.map((f) => (
              <Link key={f.title} to={f.to} className={styles.feature}>
                <span className={styles.featureIcon}>
                  <Icon d={f.icon} />
                </span>
                <h3>{f.title}</h3>
                <p>{f.text}</p>
              </Link>
            ))}
          </div>
        </section>

        <section className={styles.tourWrap}>
          <div className="container">
            {tour.map((t, i) => (
              <div key={t.shot} className={clsx(styles.tourRow, i % 2 === 1 && styles.tourRowFlip)}>
                <div className={styles.tourText}>
                  <h2>{t.title}</h2>
                  <p>{t.text}</p>
                  <Link to={t.to} className={styles.more}>
                    {t.link} →
                  </Link>
                </div>
                <Screenshot name={t.shot} alt={t.title} className={styles.tourShot} />
              </div>
            ))}
          </div>
        </section>

        <section className={clsx('container', styles.section)}>
          <div className={styles.start}>
            <div>
              <h2 className={styles.sectionTitle}>Running in five minutes</h2>
              <p className={styles.sectionLead}>All you need is Docker. The last command loads 1,000 demo products to try things on.</p>
              <ol className={styles.steps}>
                <li>
                  <Link to="/docs/getting-started/install-docker">Install in 5 minutes</Link>
                </li>
                <li>
                  <Link to="/docs/getting-started/first-steps">Take the first steps</Link>
                </li>
                <li>
                  <Link to="/docs/administration/users-and-permissions">Invite your team</Link>
                </li>
              </ol>
            </div>
            <CodeBlock language="bash" title="Terminal">
              {install}
            </CodeBlock>
          </div>
        </section>

        <section className={styles.cta}>
          <div className="container">
            <h2>Ready to look inside?</h2>
            <p>Read the guides, or browse the code on GitHub.</p>
            <div className={styles.actions}>
              <Link className={clsx('button button--lg', styles.primary)} to="/docs/">
                Read the docs
              </Link>
              <Link className={clsx('button button--lg', styles.ghost)} href="https://github.com/catlynmdm/catlyn">
                View on GitHub
              </Link>
            </div>
          </div>
        </section>
      </main>
    </Layout>
  );
}
