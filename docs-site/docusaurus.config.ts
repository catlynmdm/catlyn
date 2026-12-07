import {themes as prismThemes} from 'prism-react-renderer';
import type {Config} from '@docusaurus/types';
import type * as Preset from '@docusaurus/preset-classic';

const github = 'https://github.com/catlynmdm/catlyn';

const config: Config = {
  title: 'Catlyn Documentation',
  tagline: 'One Platform. Every Product.',
  favicon: 'img/favicon.ico',

  url: 'https://docs.catlyn.io',
  baseUrl: '/',
  organizationName: 'catlynmdm',
  projectName: 'catlyn',
  trailingSlash: true,

  // the imported upstream pages still have a few dead links; they should not stop a deploy
  onBrokenLinks: 'warn',
  onBrokenAnchors: 'ignore',

  future: {
    v4: true,
    faster: true,
  },

  markdown: {
    // .md is CommonMark, so upstream pages with raw {, < and HTML render as written; .mdx stays MDX
    format: 'detect',
    hooks: {onBrokenMarkdownLinks: 'warn', onBrokenMarkdownImages: 'warn'},
  },

  i18n: {defaultLocale: 'en', locales: ['en']},

  presets: [
    [
      'classic',
      {
        docs: {
          sidebarPath: './sidebars.ts',
          editUrl: `${github}/edit/main/docs-site/`,
          showLastUpdateTime: false,
          lastVersion: '1.0',
          versions: {
            current: {label: 'Next', path: 'next', banner: 'unreleased'},
            '1.0': {label: 'Latest', path: ''},
          },
        },
        blog: false,
        theme: {customCss: './src/css/custom.css'},
      } satisfies Preset.Options,
    ],
  ],

  themes: [
    [
      '@easyops-cn/docusaurus-search-local',
      {hashed: true, indexBlog: false, docsRouteBasePath: '/docs', highlightSearchTermsOnTargetPage: true},
    ],
  ],

  themeConfig: {
    image: 'img/catlyn-app-icon-512.png',
    colorMode: {respectPrefersColorScheme: true},
    docs: {sidebar: {hideable: true, autoCollapseCategories: true}},
    navbar: {
      logo: {alt: 'Catlyn', src: 'img/catlyn-logo-light-bg.svg', srcDark: 'img/catlyn-logo-dark-bg.svg'},
      items: [
        {type: 'docSidebar', sidebarId: 'platform', position: 'left', label: 'Platform'},
        {type: 'docSidebar', sidebarId: 'bundles', position: 'left', label: 'Bundles'},
        {to: '/releases', label: 'Releases', position: 'left'},
        {to: '/security', label: 'Security', position: 'left'},
        {type: 'docsVersionDropdown', position: 'right'},
        {href: github, position: 'right', className: 'header-github-link', 'aria-label': 'GitHub repository'},
      ],
    },
    footer: {
      style: 'dark',
      links: [
        {
          title: 'Documentation',
          items: [
            {label: 'Platform', to: '/docs/platform'},
            {label: 'Bundles', to: '/docs/bundles'},
            {label: 'Installation', to: '/docs/platform/Getting_Started/Installation/Docker_Based_Installation'},
          ],
        },
        {
          title: 'Resources',
          items: [
            {label: 'Issue Tracker', href: `${github}/issues`},
            {label: 'Releases', to: '/releases'},
            {label: 'Security Advisories', to: '/security'},
            {label: 'Notice', href: `${github}/blob/main/NOTICE.md`},
          ],
        },
        {
          title: 'Connect',
          items: [
            {label: 'catlyn.io', href: 'https://catlyn.io'},
            {label: 'GitHub', href: github},
          ],
        },
      ],
      copyright: `© ${new Date().getFullYear()} Catlyn Contributors. Licensed under GPLv3. Platform docs based on the upstream Pimcore® 11.5 documentation, © Pimcore GmbH. Pimcore® is a trademark of Pimcore GmbH.`,
    },
    prism: {
      theme: prismThemes.github,
      darkTheme: prismThemes.dracula,
      additionalLanguages: ['php', 'bash', 'yaml', 'json', 'nginx', 'apacheconf', 'sql', 'ini', 'diff'],
    },
  } satisfies Preset.ThemeConfig,
};

export default config;
