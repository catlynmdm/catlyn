import useBaseUrl from '@docusaurus/useBaseUrl';

/** One of the Catlyn icons (static/img/icons, built by the workspace bundle's scripts/icons.mjs). */
export default function Icon({name, size = 28, label}: {name: string; size?: number; label?: string}) {
  return <img className="cat-icon" src={useBaseUrl(`/img/icons/${name}.svg`)} alt={label ?? ''} width={size} height={size} />;
}
