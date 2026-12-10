import icons from '@site/static/img/icons/icons.json';
import Icon from './Icon';

const GROUPS: Record<string, string> = {objects: 'Things', sections: 'Sections', fields: 'Field types', layout: 'Layout'};

/** Every Catlyn icon with its name, by group. */
export default function IconSet() {
  return (
    <>
      {Object.entries(GROUPS).map(([group, title]) => (
        <section key={group}>
          <h3>{title}</h3>
          <div className="cat-iconset">
            {icons.filter((i) => i.group === group).map((i) => (
              <figure key={i.name}>
                <Icon name={i.name} size={40} />
                <figcaption><code>{i.name}</code><span>{i.label}</span></figcaption>
              </figure>
            ))}
          </div>
        </section>
      ))}
    </>
  );
}
