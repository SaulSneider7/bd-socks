import SiteText from '../content/SiteText';
import { useText } from '../content/useText';
import { useContactAddress } from '../content/useContactAddress';
import { Link } from 'react-router-dom';
import { FontAwesomeIcon } from '@fortawesome/react-fontawesome';
import { faEnvelope, faPhone, faMapMarkerAlt } from '@fortawesome/free-solid-svg-icons';
import { faInstagram } from '@fortawesome/free-brands-svg-icons';

const Footer = () => {
  const text = useText();
  const { address, href: addressHref } = useContactAddress();
  return (
  <footer className="bg-[#1A1A1A] text-white py-20 px-6">
    <div className="max-w-7xl mx-auto">
      <div className="grid grid-cols-1 md:grid-cols-3 gap-12 mb-16">
        <div className="space-y-6">
          <div className="text-2xl font-serif tracking-tighter text-[#C5A059]"><SiteText id="Footer.text_1" /></div>
          <p className="text-white/50 text-sm leading-relaxed max-w-xs"><SiteText id="Footer.text_2" /></p>
          <div className="flex space-x-4">
            <a href="https://www.instagram.com/bdsocks.latam/?hl=es" target="_blank" rel="noreferrer" className="w-10 h-10 rounded-full border border-white/10 flex items-center justify-center hover:bg-[#4A5D4E] hover:border-[#4A5D4E] transition-all">
              <FontAwesomeIcon icon={faInstagram} className="w-4 h-4" />
            </a>
            <a href={`mailto:${text('Footer.text_10')}`} className="w-10 h-10 rounded-full border border-white/10 flex items-center justify-center hover:bg-[#4A5D4E] hover:border-[#4A5D4E] transition-all">
              <FontAwesomeIcon icon={faEnvelope} className="w-4 h-4" />
            </a>
          </div>
        </div>

        <div>
          <h4 className="text-xs uppercase tracking-[0.3em] font-bold mb-8 text-[#C5A059]/60"><SiteText id="Footer.text_3" /></h4>
          <ul className="space-y-4 text-sm">
            <li><Link to="/envios-y-devoluciones" className="hover:text-[#C5A059] transition-colors"><SiteText id="Footer.help_link" /></Link></li>
            <li><a href="https://wa.me/51967395991" target="_blank" rel="noopener noreferrer" className="hover:text-[#C5A059] transition-colors"><SiteText id="Footer.whatsapp_link" /></a></li>
            <li><Link to="/" className="hover:text-[#C5A059] transition-colors"><SiteText id="Footer.text_4" /></Link></li>
            <li><Link to="/catalogo" className="hover:text-[#C5A059] transition-colors"><SiteText id="Footer.text_5" /></Link></li>
            <li><Link to="/#about" className="hover:text-[#C5A059] transition-colors"><SiteText id="Footer.text_6" /></Link></li>
            <li><Link to="/#locations" className="hover:text-[#C5A059] transition-colors"><SiteText id="Footer.text_7" /></Link></li>
          </ul>
        </div>

        <div>
          <h4 className="text-xs uppercase tracking-[0.3em] font-bold mb-8 text-[#C5A059]/60"><SiteText id="Footer.text_8" /></h4>
          <ul className="space-y-4 text-sm text-white/50">
            {address && <li className="flex items-start">
              <FontAwesomeIcon icon={faMapMarkerAlt} className="w-4 h-4 mr-3 mt-0.5 shrink-0 text-[#C5A059]" />
              {addressHref ? <a href={addressHref} target="_blank" rel="noopener noreferrer" className="hover:text-[#C5A059] whitespace-pre-line break-words">{address}</a> : <span className="whitespace-pre-line break-words">{address}</span>}
            </li>}
            <li className="flex items-start">
              <FontAwesomeIcon icon={faPhone} className="w-4 h-4 mr-3 mt-0.5 shrink-0 text-[#C5A059]" />
              +51 967 395 991
            </li>
            <li className="flex items-start">
              <FontAwesomeIcon icon={faEnvelope} className="w-4 h-4 mr-3 mt-0.5 shrink-0 text-[#C5A059]" /><SiteText id="Footer.text_10" /></li>
          </ul>
        </div>
      </div>

      <div className="pt-8 border-t border-white/10 flex flex-col md:flex-row justify-between items-center gap-6 text-[10px] uppercase tracking-[0.2em] font-bold text-white/30 text-center md:text-left">
        <div className="space-y-1">
          <div>© {new Date().getFullYear()} <SiteText id="Footer.text_11" /></div>
          <div ><SiteText id="Footer.text_12" /></div>
        </div>
        <div className="flex flex-col items-center md:items-end gap-1">
          <div className="text-white/20"><SiteText id="Footer.text_13" /></div>
          <div className="flex items-center">DISEÑADO POR <a href="https://tu-sitioweb.com" target="_blank" rel="noreferrer" className="text-white/50 mx-1 hover:text-[#C5A059] transition-colors decoration-dotted underline underline-offset-4">TU SITIOWEB</a>
          </div>
        </div>
      </div>
    </div>
  </footer>
);
};

export default Footer;
