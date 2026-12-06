import { useSearchParams } from 'react-router-dom';
import { bootstrap } from './bootstrap';

/** Data locale lives in the URL so links keep the language they were shared in. */
export function useDataLocale(): [string, (locale: string) => void] {
  const [params, setParams] = useSearchParams();
  const fallback = bootstrap.locales.includes(bootstrap.user.language) ? bootstrap.user.language : bootstrap.locales[0];
  const locale = params.get('locale') ?? fallback;
  const setLocale = (next: string) =>
    setParams(
      (prev) => {
        const p = new URLSearchParams(prev);
        p.set('locale', next);
        return p;
      },
      { replace: true },
    );
  return [bootstrap.locales.includes(locale) ? locale : fallback, setLocale];
}
