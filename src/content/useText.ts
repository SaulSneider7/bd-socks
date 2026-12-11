import defaults from '../../backend/resources/content/texts.json';
import { useContent } from './ContentContext';

const defaultTexts: Record<string, string> = Object.fromEntries(
  Object.entries(defaults).flatMap(([section, content]) =>
    Object.entries(content.fields).map(([key, field]) => [`${section}.${key}`, field.value]),
  ),
);

export function useText() {
  const { texts } = useContent();
  return (id: string) => texts && Object.hasOwn(texts, id) ? (texts[id] ?? '') : (defaultTexts[id] ?? '');
}
