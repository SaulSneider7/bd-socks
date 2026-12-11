import SiteText, { SiteTextBreak } from '../content/SiteText';
import { useContent } from '../content/ContentContext';

const Philosophy = () => {
  const { images } = useContent();
  return (
    <section id="about" className="py-32 px-6 bg-[#F1EFE9]">
      <div className="max-w-7xl mx-auto">
        <div className="grid lg:grid-cols-2 gap-24 items-center">
          <div className="order-2 lg:order-1" aria-label="Galería de productos BD">
            <div className="grid grid-cols-2 gap-4">
              <figure>
                <img
                  src={images['philosophy.1']?.src}
                  alt={images['philosophy.1']?.alt || 'Colección de medias premium BD en algodón orgánico'}
                  title="Medias Premium de Algodón"
                  className="rounded-2xl shadow-xl w-full object-cover"
                  loading="lazy"
                  referrerPolicy="no-referrer"
                />
                {/* Opcional: una descripción invisible para lectores de pantalla que refuerza el SEO */}
                <figcaption className="sr-only"><SiteText id="Philosophy.text_1" /></figcaption>
              </figure>

              <figure>
                <img
                  src={images['philosophy.2']?.src}
                  alt={images['philosophy.2']?.alt || 'Variedad de calcetines y medias orgánicas con 200 hilos'}
                  title="Medias Orgánicas 200 Hilos"
                  className="rounded-2xl shadow-xl mt-12 w-full object-cover"
                  loading="lazy"
                  referrerPolicy="no-referrer"
                />
                <figcaption className="sr-only"><SiteText id="Philosophy.text_2" /></figcaption>
              </figure>
            </div>
          </div>
          <div className="order-1 lg:order-2">
            <span className="text-xs uppercase tracking-[0.4em] text-[#C5A059] font-bold mb-4 block"><SiteText id="Philosophy.text_3" /></span>
            <h2 className="text-5xl font-serif mb-8 leading-tight text-[#1A1A1A]"><SiteText id="Philosophy.text_4" /> <SiteTextBreak ids={['Philosophy.text_4', 'Philosophy.text_5']} /><span className="italic text-[#4A5D4E]"><SiteText id="Philosophy.text_5" /></span></h2>
            <div className="space-y-6 text-[#1A1A1A]/70 leading-relaxed">
              <p><SiteText id="Philosophy.text_6" /></p>
              <p><SiteText id="Philosophy.text_7" /></p>
            </div>
          </div>
        </div>
      </div>
    </section>
  );
};

export default Philosophy;
