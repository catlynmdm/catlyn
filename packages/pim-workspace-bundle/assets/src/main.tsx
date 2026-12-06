import { StrictMode } from 'react';
import { createRoot } from 'react-dom/client';
import { QueryClient, QueryClientProvider } from '@tanstack/react-query';
import { BrowserRouter, Route, Routes } from 'react-router-dom';
import { bootstrap } from './bootstrap';
import { I18nProvider } from './i18n';
import { AppShell } from './layout/AppShell';
import { HomePage } from './pages/HomePage';
import { ObjectListPage } from './pages/ObjectListPage';
import { SettingsPage } from './settings/SettingsPage';
import { ClassSettingsPage } from './settings/ClassSettingsPage';
import './filters/widgets';
import './fields/types';
import './design/tokens.css';
import './design/app.css';

const queryClient = new QueryClient({
  defaultOptions: { queries: { retry: 1, refetchOnWindowFocus: false } },
});

createRoot(document.getElementById('root')!).render(
  <StrictMode>
    <QueryClientProvider client={queryClient}>
      <I18nProvider language={bootstrap.user.language}>
        <BrowserRouter basename={bootstrap.basePath}>
          <Routes>
            <Route element={<AppShell />}>
              <Route index element={<HomePage />} />
              <Route path="classes/:className" element={<ObjectListPage />} />
              <Route path="settings" element={<SettingsPage />} />
              <Route path="settings/classes/:className" element={<ClassSettingsPage />} />
              <Route path="*" element={<HomePage />} />
            </Route>
          </Routes>
        </BrowserRouter>
      </I18nProvider>
    </QueryClientProvider>
  </StrictMode>,
);
