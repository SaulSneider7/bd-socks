import { createContext, useContext } from 'react';
import type { RichNode } from './RichTitle';

export interface Product {
  id: number;
  name: string;
  price: number;
  description: string;
  image: string;
  images: string[];
  sizes: string[];
  is_featured: boolean;
}

export interface StoreLocation {
  id: number;
  title: string;
  logo: string | null;
  items: { label: string; href: string }[];
}

export interface SiteContent {
  texts?: Record<string, string>;
  styles?: Record<string, { size?: string; weight?: string; italic?: string; decoration?: string; color?: string; document?: RichNode }>;
  products: Product[];
  heroSlides: { id: number; src: string; alt: string }[];
  images: Record<string, { src: string; alt: string; link_url?: string | null; mobile_src?: string | null }>;
  locations: StoreLocation[];
  mainLocation: StoreLocation | null;
}

export const ContentContext = createContext<SiteContent | null>(null);

export function useContent() {
  const content = useContext(ContentContext);
  if (!content) throw new Error('El contenido debe cargarse antes de mostrar la página.');
  return content;
}
