export interface BootstrapUser {
  id: number;
  name: string;
  displayName: string;
  email: string | null;
  language: string;
  admin: boolean;
  permissions: Record<string, boolean>;
}

export interface Bootstrap {
  title: string;
  basePath: string;
  apiBase: string;
  adminUrl: string;
  csrfToken: string;
  locales: string[];
  defaultPageSize?: number;
  /** ES module URLs loaded before the app starts. */
  extensions?: string[];
  user: BootstrapUser;
}

// Rendered by the server into the page shell.
export const bootstrap: Bootstrap = JSON.parse(
  document.getElementById('catlyn-workspace-bootstrap')?.textContent ?? '{}',
);
