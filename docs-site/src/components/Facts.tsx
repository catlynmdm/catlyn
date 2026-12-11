import type {ReactNode} from 'react';

/** A row of short facts at the top of a guide: label above, value below. */
export default function Facts({items}: {items: [string, ReactNode][]}) {
  return (
    <dl className="cat-facts">
      {items.map(([label, value]) => (
        <div key={label} className="cat-facts__item">
          <dt>{label}</dt>
          <dd>{value}</dd>
        </div>
      ))}
    </dl>
  );
}
