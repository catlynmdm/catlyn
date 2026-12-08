import { StrictMode } from 'react';
import { createRoot } from 'react-dom/client';
import { QueryClient, QueryClientProvider } from '@tanstack/react-query';
import { BrowserRouter, Route, Routes } from 'react-router';
import { bootstrap, isSignedIn } from './bootstrap';
import { GuestApp } from './auth/GuestApp';
import { I18nProvider } from './i18n';
import { AppShell } from './layout/AppShell';
import { DashboardPage } from './pages/DashboardPage';
import { ObjectListPage } from './pages/ObjectListPage';
import { ObjectDetailPage } from './pages/ObjectDetailPage';
import { loadExtensions } from './extensions';
import { SettingsPage } from './settings/SettingsPage';
import { ClassSettingsPage } from './settings/ClassSettingsPage';
import { UsersPage } from './access/UsersPage';
import { RolesPage } from './access/RolesPage';
import { ClassListPage } from './classes/ClassListPage';
import { AssetsPage } from './dam/AssetsPage';
import { ClassEditorPage } from './classes/ClassEditorPage';
import { ReportsPage } from './reports/ReportsPage';
import './filters/widgets';
import './filters/inline';
import './fields/types';
import './fields/detail';
import './fields/containers';
import './dashboard/builtin';
import './design/tokens.css';
import './design/app.css';
import './design/shell.css';
import './design/auth.css';
import './design/list.css';
import './design/detail.css';

const queryClient = new QueryClient({
  defaultOptions: { queries: { retry: 1, refetchOnWindowFocus: false } },
});

const root = createRoot(document.getElementById('root')!);

// extensions register their field types before the first render
if (!isSignedIn()) {
  root.render(
    <StrictMode>
      <GuestApp />
    </StrictMode>,
  );
} else loadExtensions().then(() => root.render(
  <StrictMode>
    <QueryClientProvider client={queryClient}>
      <I18nProvider language={bootstrap.user.language}>
        <BrowserRouter basename={bootstrap.basePath}>
          <Routes>
            <Route element={<AppShell />}>
              <Route index element={<DashboardPage />} />
              <Route path="classes/:className" element={<ObjectListPage />} />
              <Route path="classes/:className/new" element={<ObjectDetailPage mode="create" />} />
              <Route path="classes/:className/:id" element={<ObjectDetailPage mode="view" />} />
              <Route path="classes/:className/:id/edit" element={<ObjectDetailPage mode="edit" />} />
              <Route path="settings" element={<SettingsPage />} />
              <Route path="settings/classes/:className" element={<ClassSettingsPage />} />
              <Route path="users" element={<UsersPage />} />
              <Route path="roles" element={<RolesPage />} />
              <Route path="class-editor" element={<ClassListPage />} />
              <Route path="class-editor/:id" element={<ClassEditorPage />} />
              <Route path="reports" element={<ReportsPage />} />
              <Route path="reports/:id" element={<ReportsPage />} />
              <Route path="assets" element={<AssetsPage />} />
              <Route path="*" element={<DashboardPage />} />
            </Route>
          </Routes>
        </BrowserRouter>
      </I18nProvider>
    </QueryClientProvider>
  </StrictMode>,
));
