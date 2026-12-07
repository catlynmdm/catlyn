import '@testing-library/jest-dom/vitest';
import { afterEach } from 'vitest';
import { cleanup } from '@testing-library/react';

// the server renders this into the page shell; modules read it when imported
const shell = document.createElement('script');
shell.id = 'catlyn-workspace-bootstrap';
shell.type = 'application/json';
shell.textContent = JSON.stringify({
  title: 'Test',
  basePath: '/pim',
  apiBase: '/pim/api/v1',
  adminUrl: '/admin',
  csrfToken: 'test-token',
  locales: ['en', 'de'],
  user: { id: 1, name: 'admin', displayName: 'Admin', email: null, language: 'en', admin: true, permissions: {} },
});
document.head.appendChild(shell);

afterEach(() => cleanup());
