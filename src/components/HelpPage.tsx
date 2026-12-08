import { useEffect } from 'react';
import { Link } from 'react-router-dom';
import { FontAwesomeIcon } from '@fortawesome/react-fontawesome';
import { faWhatsapp } from '@fortawesome/free-brands-svg-icons';
import { faArrowLeft, faArrowRight, faPlus } from '@fortawesome/free-solid-svg-icons';
import SiteText from '../content/SiteText';
import { useText } from '../content/useText';

const topics = [
  { id: 'products', questions: ['size', 'material', 'care'] },
  { id: 'orders', questions: ['buy', 'shipping', 'tracking'] },
  { id: 'changes', questions: ['exchange', 'issue'] },
  { id: 'website', questions: ['technical', 'feedback'] },
];

export default function HelpPage() {
  const text = useText();
  const title = text('HelpPage.title');
  const whatsapp = `https://wa.me/51967395991?text=${encodeURIComponent(text('HelpPage.contact_message'))}`;

  useEffect(() => {
    window.scrollTo(0, 0);
  }, []);

  useEffect(() => {
    const previous = document.title;
    document.title = `${title} | BD SOCKS`;
    return () => { document.title = previous; };
  }, [title]);

  return (
    <div className="pt-32 pb-20 md:pt-40 md:pb-28 px-6 bg-[#F9F7F2]">
      <div className="max-w-6xl mx-auto">
        <Link to="/" className="inline-flex items-center gap-2 text-xs uppercase tracking-widest text-[#4A5D4E] hover:underline underline-offset-4 mb-10">
          <FontAwesomeIcon icon={faArrowLeft} /><SiteText id="HelpPage.back" />
        </Link>
        <header className="max-w-3xl mb-12 md:mb-20">
          <p className="text-xs font-bold uppercase tracking-[0.25em] text-[#8B703E] mb-5"><SiteText id="HelpPage.eyebrow" /></p>
          <h1 className="font-serif text-4xl sm:text-5xl md:text-7xl leading-tight mb-6"><SiteText id="HelpPage.title" /></h1>
          <p className="text-base md:text-lg leading-relaxed text-[#1A1A1A]/65"><SiteText id="HelpPage.intro" /></p>
        </header>

        <div className="grid lg:grid-cols-[260px_minmax(0,1fr)] gap-10 lg:gap-16 items-start">
          <nav aria-label={text('HelpPage.topics')} className="lg:sticky lg:top-28 rounded-2xl border border-[#4A5D4E]/15 bg-[#F1EFE9] p-6">
            <h2 className="font-serif text-xl mb-5"><SiteText id="HelpPage.topics" /></h2>
            <ul className="space-y-2">
              {topics.map(({ id }, index) => (
                <li key={id}><a href={`#help-${id}`} className="flex items-start gap-3 py-3 text-sm leading-relaxed text-[#4A5D4E] hover:underline underline-offset-4">
                  <span className="text-[#8B703E] text-xs pt-0.5" aria-hidden="true">0{index + 1}</span><SiteText id={`HelpPage.${id}`} />
                </a></li>
              ))}
            </ul>
          </nav>

          <div className="min-w-0 space-y-12">
            {topics.map(({ id, questions }) => (
              <section key={id} id={`help-${id}`} aria-labelledby={`help-title-${id}`} className="scroll-mt-28">
                <h2 id={`help-title-${id}`} className="font-serif text-2xl md:text-3xl mb-5 text-[#4A5D4E]"><SiteText id={`HelpPage.${id}`} /></h2>
                <div className="border-t border-[#4A5D4E]/20">
                  {questions.map((question) => (
                    <details key={question} className="group border-b border-[#4A5D4E]/20">
                      <summary className="flex cursor-pointer list-none items-center justify-between gap-5 py-6 font-medium text-base md:text-lg focus-visible:outline-2 focus-visible:outline-[#4A5D4E] [&::-webkit-details-marker]:hidden">
                        <SiteText id={`HelpPage.${question}_question`} />
                        <FontAwesomeIcon icon={faPlus} className="shrink-0 text-sm text-[#8B703E] transition-transform group-open:rotate-45" />
                      </summary>
                      <p className="pb-7 pr-5 text-[#1A1A1A]/65 leading-relaxed break-words"><SiteText id={`HelpPage.${question}_answer`} /></p>
                    </details>
                  ))}
                </div>
              </section>
            ))}
          </div>
        </div>

        <section className="mt-16 md:mt-24 rounded-3xl bg-[#4A5D4E] text-white p-8 md:p-12 grid md:grid-cols-[1fr_auto] gap-8 items-center" aria-labelledby="help-contact-title">
          <div className="max-w-xl">
            <h2 id="help-contact-title" className="font-serif text-3xl md:text-4xl mb-4"><SiteText id="HelpPage.contact_title" /></h2>
            <p className="text-white/75 leading-relaxed"><SiteText id="HelpPage.contact_body" /></p>
          </div>
          <div className="flex flex-col gap-5 items-center">
            <a href={whatsapp} target="_blank" rel="noopener noreferrer" className="inline-flex w-full justify-center items-center gap-3 rounded-full bg-[#F9F7F2] text-[#4A5D4E] px-7 py-4 font-bold text-sm hover:bg-white transition-colors">
              <FontAwesomeIcon icon={faWhatsapp} className="text-xl" /><SiteText id="HelpPage.contact_button" />
            </a>
            <Link to="/catalogo" className="inline-flex items-center gap-3 text-sm hover:underline underline-offset-4"><SiteText id="HelpPage.catalog_button" /><FontAwesomeIcon icon={faArrowRight} /></Link>
          </div>
        </section>
      </div>
    </div>
  );
}
