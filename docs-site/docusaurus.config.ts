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

  onBrokenLinks: 'throw',
  onBrokenAnchors: 'warn',

  future: {
    v4: true,
    faster: true,
  },

  markdown: {
    format: 'detect',
    hooks: {onBrokenMarkdownLinks: 'throw', onBrokenMarkdownImages: 'throw'},
  },

  i18n: {defaultLocale: 'en', locales: ['en']},

  headTags: [
    {tagName: 'link', attributes: {rel: 'preload', href: '/fonts/Outfit-Variable.ttf', as: 'font', type: 'font/ttf', crossorigin: 'anonymous'}},
  ],

  clientModules: ['./src/clientModules/copyInlineCode.ts'],

  presets: [
    [
      'classic',
      {
        docs: {
          sidebarPath: './sidebars.ts',
          editUrl: `${github}/edit/main/docs-site/`,
          showLastUpdateTime: true,
        },
        blog: false,
        sitemap: {lastmod: 'date', changefreq: null, priority: null},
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
    docs: {sidebar: {hideable: true, autoCollapseCategories: false}},
    navbar: {
      logo: {alt: 'Catlyn', src: 'img/catlyn-logo-light-bg.svg', srcDark: 'img/catlyn-logo-dark-bg.svg'},
      items: [
        {type: 'docSidebar', sidebarId: 'docs', position: 'left', label: 'Docs'},
        {type: 'docSidebar', sidebarId: 'bundles', position: 'left', label: 'Bundles'},
        {to: '/docs/api', label: 'API', position: 'left'},
        {to: '/docs/support', label: 'Support', position: 'right'},
        {to: '/releases', label: 'Releases', position: 'right'},
        {to: '/security', label: 'Security', position: 'right'},
        {href: github, position: 'right', className: 'header-github-link', 'aria-label': 'GitHub repository'},
      ],
    },
    footer: {
      style: 'dark',
      logo: {alt: 'Catlyn', src: 'img/catlyn-logo-dark-bg.svg', height: 32},
      links: [
        {
          title: 'Get started',
          items: [
            {label: 'Install in 5 minutes', to: '/docs/getting-started/install-docker'},
            {label: 'First steps', to: '/docs/getting-started/first-steps'},
            {label: 'Requirements', to: '/docs/getting-started/requirements'},
          ],
        },
        {
          title: 'Guides',
          items: [
            {label: 'Workspace guide', to: '/docs/workspace/overview'},
            {label: 'Users and permissions', to: '/docs/administration/users-and-permissions'},
            {label: 'Extending', to: '/docs/extending'},
            {label: 'Bundles', to: '/docs/bundles'},
          ],
        },
        {
          title: 'Project',
          items: [
            {label: 'GitHub', href: github},
            {label: 'Issue tracker', href: `${github}/issues`},
            {label: 'Releases', to: '/releases'},
            {label: 'Security', to: '/security'},
            {label: 'Security and support', to: '/docs/support'},
            {label: 'Notice', href: `${github}/blob/main/NOTICE.md`},
          ],
        },
      ],
      copyright: `© ${new Date().getFullYear()} Catlyn Contributors · Licensed under GPLv3`,
    },
    prism: {
      theme: prismThemes.github,
      darkTheme: prismThemes.vsDark,
      additionalLanguages: ['php', 'bash', 'yaml', 'json', 'nginx', 'apacheconf', 'sql', 'ini', 'diff'],
    },
  } satisfies Preset.ThemeConfig,
};

export default config;
