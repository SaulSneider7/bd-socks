import { useText } from './useText';
import { useContent } from './ContentContext';
import type { CSSProperties } from 'react';
import definitions from '../../backend/resources/content/texts.json';
import RichTitle from './RichTitle';

const formattable = new Set(Object.entries(definitions).flatMap(([section, definition]) =>
  Object.entries(definition.fields).filter(([, field]) => 'formattable' in field && field.formattable).map(([key]) => `${section}.${key}`),
));

/** Legacy plain text and the explicitly supported rich title document. */
export default function SiteText({ id }: { id: string }) {
  const text = useText();
  const { styles } = useContent();
  const value = text(id);
  const format = formattable.has(id) ? styles?.[id] : undefined;
  const style: CSSProperties = {};
  if (format && !format.document) {
    if (['0.75', '1', '1.25', '1.5', '2'].includes(format.size ?? '')) {
      style.fontSize = `${format.size}em`;
      style.lineHeight = 1.15;
      style.overflowWrap = 'anywhere';
    }
    if (format.weight === 'bold' || format.weight === 'normal') style.fontWeight = format.weight;
    if (format.italic === 'italic' || format.italic === 'normal') style.fontStyle = format.italic;
    if (format.decoration === 'underline' || format.decoration === 'none') style.textDecoration = format.decoration;
    if (/^#[\da-f]{6}$/i.test(format.color ?? '')) style.color = format.color;
  }
  return <span data-site-text={id} data-empty={value.trim() ? undefined : true} hidden={!value.trim()} className="whitespace-pre-line" style={style}>{format?.document ? <RichTitle document={format.document} /> : value}</span>;
}

/** Avoid a blank line when one fragment of a split heading has been hidden. */
export function SiteTextBreak({ ids, className }: { ids: string[]; className?: string }) {
  const text = useText();
  return ids.every(id => text(id).trim()) ? <br className={className} /> : null;
}
