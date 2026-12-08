import { useContent } from '../content/ContentContext';

export default function CampaignBanner() {
  const banner = useContent().images['banner.1'];
  if (!banner?.src) return null;

  const image = (
    <picture>
      {banner.mobile_src && <source media="(max-width: 767px)" srcSet={banner.mobile_src} />}
      <img
        src={banner.src}
        alt={banner.alt || 'Promoción BD SOCKS'}
        className={`block w-full object-cover object-center md:h-auto ${banner.mobile_src ? 'h-auto' : 'h-[clamp(200px,56vw,360px)]'}`}
        fetchPriority="high"
        decoding="async"
      />
    </picture>
  );
  const link = banner.link_url && /^https?:\/\//i.test(banner.link_url) ? banner.link_url : null;

  return (
    <section className="w-full pt-20" aria-label="Campaña especial">
      {link ? <a href={link} className="block overflow-hidden transition-opacity hover:opacity-95 focus-visible:outline-4 focus-visible:outline-offset-[-4px] focus-visible:outline-[#C5A059]">{image}</a> : image}
    </section>
  );
}
