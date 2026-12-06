import { Link, useLocation } from 'react-router-dom';
import { useClasses } from '../api/hooks';
import { useI18n } from '../i18n';
import { ErrorState } from '../components/States';

export function HomePage() {
  const { t, number } = useI18n();
  const classes = useClasses();
  const { search } = useLocation();

  return (
    <div className="page">
      <div className="page-head">
        <div>
          <h1>{t('home.title')}</h1>
          <p className="muted">{t('home.subtitle')}</p>
        </div>
      </div>
      {classes.isError && <ErrorState onRetry={() => classes.refetch()} />}
      <div className="cards">
        {classes.isLoading && [0, 1, 2].map((i) => <div key={i} className="card card-skeleton" />)}
        {classes.data?.map((c) => (
          <Link key={c.id} to={`/classes/${c.name}${search}`} className="card">
            {c.icon && <img src={c.icon} alt="" className="card-icon" />}
            <div>
              <div className="card-title">{c.title}</div>
              <div className="muted">{t('home.records', { count: number(c.count) })}</div>
            </div>
          </Link>
        ))}
      </div>
    </div>
  );
}
