import type {ReactNode} from 'react';
import Link from '@docusaurus/Link';
import Icon from './Icon';

export interface CardProps {
  icon: string;
  title: ReactNode;
  children?: ReactNode;
  /** a short line in the top corner, e.g. "Free" */
  badge?: string;
  /** green (default) for included things, blue for things on request */
  badgeTone?: 'green' | 'blue';
  to?: string;
}

/** A card with a Catlyn icon; links when it has "to". */
export function Card({icon, title, children, badge, badgeTone = 'green', to}: CardProps) {
  const body = (
    <>
      <div className="cat-card__head">
        <Icon name={icon} size={36} />
        {badge && <span className={`cat-card__badge${badgeTone === 'blue' ? ' cat-card__badge--blue' : ''}`}>{badge}</span>}
      </div>
      <h3 className="cat-card__title">{title}</h3>
      {children && <div className="cat-card__text">{children}</div>}
    </>
  );
  return to ? <Link className="cat-card cat-card--link" to={to}>{body}</Link> : <div className="cat-card">{body}</div>;
}

/** Cards in a responsive grid. */
export default function Cards({children}: {children: ReactNode}) {
  return <div className="cat-cards">{children}</div>;
}
