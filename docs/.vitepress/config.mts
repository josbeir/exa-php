import { defineConfig } from 'vitepress'

export default defineConfig({
  title: 'Exa PHP SDK',
  description: 'An unofficial PHP SDK for the Exa API. Search the web, retrieve page content, and run Exa research.',
  lang: 'en',
  srcExclude: ['README.md'],
  transformPageData(pageData, { siteConfig }) {
    pageData.frontmatter.head ??= []
    pageData.frontmatter.head.push(['link', {
      rel: 'icon',
      href: `${siteConfig.site.base}exa-symbol-blue.svg`,
      type: 'image/svg+xml',
    }])
  },
  themeConfig: {
    logo: {
      light: '/exa-symbol-blue.svg',
      dark: '/exa-symbol-white.svg',
      alt: '',
    },
    nav: [
      { text: 'Guides', link: '/introduction', activeMatch: '^/(?!$)' },
      { text: 'Exa API', link: 'https://exa.ai/docs' },
    ],
    sidebar: [
      {
        text: 'Start here',
        items: [
          { text: 'Introduction', link: '/introduction' },
          { text: 'Quickstart', link: '/quickstart' },
        ],
      },
      {
        text: 'Search and retrieval',
        items: [
          { text: 'Search the web', link: '/search' },
          { text: 'Get page contents', link: '/contents' },
          { text: 'Get a cited answer', link: '/answer' },
        ],
      },
      {
        text: 'Research and automation',
        items: [
          { text: 'Run Agent research', link: '/agent' },
          { text: 'Monitor changes', link: '/monitors' },
          { text: 'Add Exa to a model', link: '/tools' },
        ],
      },
      {
        text: 'PHP integration',
        items: [
          { text: 'Streaming', link: '/streaming' },
          { text: 'HTTP and pagination', link: '/transport' },
          { text: 'Async I/O', link: '/async' },
          { text: 'Errors and warnings', link: '/errors' },
        ],
      },
    ],
    outline: { level: [2, 3] },
    search: { provider: 'local' },
    socialLinks: [{ icon: 'github', link: 'https://github.com/josbeir/exa-php-sdk' }],
    footer: { message: 'A community SDK for the Exa API.' },
  },
})
