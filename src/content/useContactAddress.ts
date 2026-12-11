import { useContent } from './ContentContext';
import { useText } from './useText';

export function useContactAddress() {
  const { texts } = useContent();
  const text = useText();
  const address = (texts && Object.hasOwn(texts, 'Contact.address') ? text('Contact.address') : text('Footer.text_9')).trim();
  const url = text('Contact.address_url').trim();
  let href: string | undefined;
  try {
    const parsed = new URL(url);
    if (['http:', 'https:'].includes(parsed.protocol)) href = parsed.href;
  } catch { /* An address may intentionally have no link. */ }
  return { address, href };
}
