import { useText } from './useText';

/** Plain text only: React escapes markup entered in the administration panel. */
export default function SiteText({ id }: { id: string }) {
  const text = useText();
  return <span className="whitespace-pre-line">{text(id)}</span>;
}
