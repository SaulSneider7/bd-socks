import { useEffect } from 'react';
import { Link } from 'react-router-dom';
import SiteText from '../content/SiteText';
import { useText } from '../content/useText';

export default function HelpPage() {
  const text = useText();
  const title = text('HelpPage.page_title');
  const email = text('HelpPage.admin_email').trim();
  const emailHref = /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email) ? `mailto:${email}` : undefined;

  useEffect(() => { window.scrollTo(0, 0); }, []);
  useEffect(() => {
    const previous = document.title;
    document.title = `${title || 'Envíos y devoluciones'} | BD`;
    return () => { document.title = previous; };
  }, [title]);

  const paragraph = (key: string) => text(`HelpPage.${key}`).trim()
    ? <p className="whitespace-pre-line break-words"><SiteText id={`HelpPage.${key}`} /></p> : null;
  const bullets = (keys: string[]) => {
    const visible = keys.filter(key => text(`HelpPage.${key}`).trim());
    return visible.length ? <ul className="list-disc pl-6 space-y-2 marker:text-[#4A5D4E]">
      {visible.map(key => <li key={key} className="pl-1 break-words"><SiteText id={`HelpPage.${key}`} /></li>)}
    </ul> : null;
  };

  return (
    <article className="bg-white px-6 pt-32 pb-24 sm:pt-40 sm:pb-32">
      <div className="max-w-[720px] mx-auto">
        <header className="mb-12 sm:mb-16">
          <h1 className="text-center font-sans text-3xl sm:text-4xl font-normal leading-tight tracking-tight text-[#1A1A1A]">
            <SiteText id="HelpPage.page_title" />
          </h1>
        </header>

        <div className="text-sm sm:text-[15px] leading-8 tracking-[0.015em] text-[#666] space-y-10">
          <section aria-label={text('HelpPage.shipping_title') || undefined} className="space-y-4">
            <p><strong className="font-semibold text-[#454545]"><SiteText id="HelpPage.shipping_title" /></strong>
              {text('HelpPage.shipping_title').trim() && text('HelpPage.delivery_time').trim() ? ' — ' : null}
              <SiteText id="HelpPage.delivery_time" />
            </p>
            {paragraph('paid_shipping')}
            {paragraph('free_shipping')}
            {paragraph('dispatch_note')}
          </section>

          <section className="space-y-4">
            <h2 className="text-sm sm:text-[15px] font-semibold text-[#454545]"><SiteText id="HelpPage.shipping_information_title" /></h2>
            {paragraph('administration_help')}
            {email && <p>{emailHref
              ? <a href={emailHref} className="text-[#4A5D4E] underline underline-offset-4 break-all hover:text-[#1A1A1A]">{email}</a>
              : <span className="break-all">{email}</span>}</p>}
            {bullets(['address_notice', 'busy_period_notice', 'tracking_notice'])}
          </section>

          <section className="space-y-5">
            <h2 className="text-center font-sans text-xl sm:text-2xl font-normal text-[#1A1A1A] pt-2 pb-1"><SiteText id="HelpPage.returns_title" /></h2>
            {paragraph('returns_intro')}
            {bullets(['return_condition', 'return_period'])}
            {paragraph('return_instructions')}
            {paragraph('refund_information')}
          </section>

          <section className="space-y-5">
            <h2 className="text-center font-sans text-xl sm:text-2xl font-normal text-[#1A1A1A] pt-2 pb-1"><SiteText id="HelpPage.exchanges_title" /></h2>
            {paragraph('exchanges_information')}
          </section>
        </div>

        <div className="mt-14 border-t border-[#1A1A1A]/10 pt-6">
          <Link to="/" className="text-xs uppercase tracking-widest text-[#4A5D4E] hover:underline underline-offset-4"><SiteText id="HelpPage.back" /></Link>
        </div>
      </div>
    </article>
  );
}
