import { Fragment, type ReactNode, type CSSProperties } from 'react';

export interface RichNode {
  type: string;
  text?: string;
  attrs?: { level?: number; 'data-color'?: string };
  marks?: { type: string; attrs?: { 'data-color'?: string } }[];
  content?: RichNode[];
}

/** Render only known TipTap nodes as React elements. Never inject saved HTML. */
export default function RichTitle({ document }: { document: RichNode }) {
  let budget = 2000;
  function render(node: RichNode, depth = 0): ReactNode {
    if (!node || depth > 8 || --budget < 0) return null;
    if (node.type === 'hardBreak') return <br />;
    if (node.type === 'text') {
      let result: ReactNode = typeof node.text === 'string' ? node.text : '';
      for (const mark of node.marks ?? []) {
        switch (mark.type) {
          case 'bold': result = <strong>{result}</strong>; break;
          case 'italic': result = <em>{result}</em>; break;
          case 'underline': result = <u>{result}</u>; break;
          case 'strike': result = <s>{result}</s>; break;
          case 'small': result = <span style={{ fontSize: '0.75em' }}>{result}</span>; break;
          case 'textColor': {
            const color = mark.attrs?.['data-color'];
            if (typeof color === 'string' && /^#[\da-f]{6}$/i.test(color)) result = <span style={{ color }}>{result}</span>;
            break;
          }
        }
      }
      return result;
    }
    if (!['doc', 'paragraph', 'heading', 'lead'].includes(node.type)) return null;
    const content = (node.content ?? []).map((child, index) => <Fragment key={index}>{['doc', 'lead'].includes(node.type) && index > 0 ? <br /> : null}{render(child, depth + 1)}</Fragment>);
    if (node.type === 'lead') return <span style={{ fontSize: '1.25em', lineHeight: 1.15 }}>{content}</span>;
    if (node.type === 'heading') {
      const sizes: Record<number, string> = { 1: '2em', 2: '1.5em', 3: '1.25em', 4: '1em', 5: '0.875em', 6: '0.75em' };
      const style: CSSProperties = { fontSize: sizes[node.attrs?.level ?? 3] ?? '1em', lineHeight: 1.15 };
      return <span style={style}>{content}</span>;
    }
    return <>{content}</>;
  }
  return <span className="site-rich-title" style={{ fontWeight: 'normal', fontStyle: 'normal', overflowWrap: 'anywhere' }}>{render(document)}</span>;
}
