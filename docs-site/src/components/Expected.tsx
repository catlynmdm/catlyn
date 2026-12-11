import type {ReactNode} from 'react';

/** What the reader should see after running the commands above it. */
export default function Expected({children, title = 'Expected result'}: {children: ReactNode; title?: string}) {
  return (
    <div className="cat-expected">
      <div className="cat-expected__title">
        <svg viewBox="0 0 20 20" width="16" height="16" aria-hidden="true">
          <path fill="currentColor" d="M10 1.5a8.5 8.5 0 1 0 0 17 8.5 8.5 0 0 0 0-17Zm4.03 6.28-4.75 5.5a.75.75 0 0 1-1.1.04l-2.25-2.25a.75.75 0 1 1 1.06-1.06l1.68 1.68 4.22-4.89a.75.75 0 1 1 1.14.98Z" />
        </svg>
        {title}
      </div>
      <div className="cat-expected__body">{children}</div>
    </div>
  );
}
