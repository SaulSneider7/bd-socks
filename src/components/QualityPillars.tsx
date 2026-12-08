import SiteText from '../content/SiteText';
import { motion } from 'framer-motion';

const QualityPillars = () => {
  return (
    <section className="py-32 bg-[#1A1A1A] text-white px-6" aria-labelledby="pillars-title">
      <div className="max-w-7xl mx-auto">
        <div className="text-center mb-24">
          <span className="text-xs uppercase tracking-[0.4em] text-[#C5A059] font-bold mb-4 block"><SiteText id="QualityPillars.text_1" /></span>
          {/* SEO: H2 con la palabra clave principal integrada */}
          <h2 id="pillars-title" className="text-5xl font-serif italic"><SiteText id="QualityPillars.text_2" /> <span className="text-[#C5A059]"><SiteText id="QualityPillars.text_3" /></span>?
          </h2>
        </div>

        <div className="grid md:grid-cols-3 gap-16">
          {/* Pilar 01 */}
          <motion.div
            initial={{ opacity: 0, y: 20 }}
            whileInView={{ opacity: 1, y: 0 }}
            viewport={{ once: true }}
            className="space-y-6 text-center"
          >
            <div className="text-6xl font-serif italic text-[#4A5D4E]" aria-hidden="true">01</div>
            <h3 className="text-2xl font-serif"><SiteText id="QualityPillars.text_4" /></h3>
            <p className="text-white/50 text-sm leading-relaxed"><SiteText id="QualityPillars.text_5" /></p>
          </motion.div>

          {/* Pilar 02 */}
          <motion.div
            initial={{ opacity: 0, y: 20 }}
            whileInView={{ opacity: 1, y: 0 }}
            transition={{ delay: 0.2 }}
            viewport={{ once: true }}
            className="space-y-6 text-center"
          >
            <div className="text-6xl font-serif italic text-[#4A5D4E]" aria-hidden="true">02</div>
            {/* SEO: Frase clave exacta inyectada en el título */}
            <h3 className="text-2xl font-serif"><SiteText id="QualityPillars.text_6" /></h3>
            <p className="text-white/50 text-sm leading-relaxed"><SiteText id="QualityPillars.text_7" /> <strong><SiteText id="QualityPillars.text_8" /></strong> <SiteText id="QualityPillars.text_9" /></p>
          </motion.div>

          {/* Pilar 03 */}
          <motion.div
            initial={{ opacity: 0, y: 20 }}
            whileInView={{ opacity: 1, y: 0 }}
            transition={{ delay: 0.4 }}
            viewport={{ once: true }}
            className="space-y-6 text-center"
          >
            <div className="text-6xl font-serif italic text-[#4A5D4E]" aria-hidden="true">03</div>
            <h3 className="text-2xl font-serif"><SiteText id="QualityPillars.text_10" /></h3>
            <p className="text-white/50 text-sm leading-relaxed"><SiteText id="QualityPillars.text_11" /></p>
          </motion.div>
        </div>
      </div>
    </section>
  );
};

export default QualityPillars;