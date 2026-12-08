import useBaseUrl from '@docusaurus/useBaseUrl';
import clsx from 'clsx';

interface Props {
  /** file name in static/img/screenshots, without .webp */
  src: string;
  alt: string;
  /** phone screenshots */
  narrow?: boolean;
  caption?: string;
}

/** A workspace screenshot in a light browser frame. */
export default function Shot({src, alt, narrow, caption}: Props) {
  const url = useBaseUrl(`/img/screenshots/${src}.webp`);
  return (
    <figure className={clsx('shot', narrow && 'shot--narrow')}>
      <div className="shot__frame">
        {!narrow && (
          <div className="shot__bar" aria-hidden="true">
            <span />
            <span />
            <span />
          </div>
        )}
        <a href={url} target="_blank" rel="noopener">
          <img src={url} alt={alt} loading="lazy" decoding="async" width={narrow ? 390 : 1440} height={narrow ? 844 : 900} />
        </a>
      </div>
      {caption && <figcaption>{caption}</figcaption>}
    </figure>
  );
}
