import assert from 'node:assert/strict';
import { createServer } from 'vite';
import React from 'react';
import { renderToStaticMarkup } from 'react-dom/server';
import { MemoryRouter } from 'react-router-dom';
import { readFileSync } from 'node:fs';

const server = await createServer({ configFile: false, optimizeDeps: { noDiscovery: true, include: [] }, server: { middlewareMode: true, hmr: false, watch: null }, appType: 'custom' });
try {
  const { changeCartQuantity, removeCartItem } = await server.ssrLoadModule('/src/cart.ts');
  const cart = [{ id: 1, selectedSize: 'M', quantity: 1 }, { id: 1, selectedSize: 'L', quantity: 2 }, { id: 2, quantity: 1 }];
  assert.deepEqual(changeCartQuantity(cart, 1, 1, 'M').map(item => item.quantity), [2, 2, 1]);
  assert.deepEqual(changeCartQuantity(cart, 1, -1, 'M').map(item => item.quantity), [1, 2, 1]);
  assert.deepEqual(removeCartItem(cart, 1, 'M'), [cart[1], cart[2]]);
  assert.deepEqual(removeCartItem(cart, 2), [cart[0], cart[1]]);
  assert.equal(cart[0].quantity, 1);
  const { ContentContext } = await server.ssrLoadModule('/src/content/ContentContext.ts');
  const { default: SiteText } = await server.ssrLoadModule('/src/content/SiteText.tsx');
  const { SiteTextBreak } = await server.ssrLoadModule('/src/content/SiteText.tsx');
  const definitions = JSON.parse(readFileSync('backend/resources/content/texts.json', 'utf8'));
  const content = { products: [{ id: 1, name: 'Producto', price: 25, image: '/test.webp', images: ['/test.webp'], sizes: ['M'], is_featured: true }], images: {}, heroSlides: [], locations: [], mainLocation: null };
  const render = (element, texts, overrides = {}) => renderToStaticMarkup(
    React.createElement(ContentContext.Provider, { value: { ...content, texts, ...overrides } },
      React.createElement(MemoryRouter, null, element)),
  );
  const override = '<script>alert("texto")</script> Perú\nSegunda línea';
  const html = render(React.createElement(SiteText, { id: 'Hero.text_2' }), { 'Hero.text_2': override });
  assert.ok(html.includes('&lt;script&gt;'));
  assert.ok(!html.includes('<script>'));
  assert.ok(html.includes('Perú\nSegunda línea'));
  assert.ok(render(React.createElement(SiteText, { id: 'Hero.text_2' })).includes('Sofisticación'));
  const empty = render(React.createElement(SiteText, { id: 'Hero.text_2' }), { 'Hero.text_2': '' });
  assert.ok(empty.includes('data-empty="true"'));
  assert.ok(!empty.includes('Sofisticación'));
  assert.equal(render(React.createElement(SiteTextBreak, { ids: ['Hero.text_2', 'Hero.text_3'] }), { 'Hero.text_2': '' }), '');
  const formatted = render(React.createElement(SiteText, { id: 'Hero.text_2' }), {}, { styles: { 'Hero.text_2': { size: '1.5', weight: 'bold', italic: 'normal', decoration: 'underline', color: '#123456' } } });
  for (const style of ['font-size:1.5em', 'font-weight:bold', 'font-style:normal', 'text-decoration:underline', 'color:#123456']) assert.ok(formatted.includes(style));
  const invalidStyle = render(React.createElement(SiteText, { id: 'Hero.text_2' }), {}, { styles: { 'Hero.text_2': { size: '9999', color: 'url(javascript:alert(1))' } } });
  assert.ok(!invalidStyle.includes('9999') && !invalidStyle.includes('javascript'));
  const richDoc = { type: 'doc', content: [{ type: 'heading', attrs: { level: 2 }, content: [
    { type: 'text', text: 'Una ' },
    { type: 'text', text: 'palabra', marks: [{ type: 'bold' }, { type: 'textColor', attrs: { 'data-color': '#C5A059' } }] },
    { type: 'hardBreak' },
    { type: 'text', text: '<script>alert(1)</script>', marks: [{ type: 'link', attrs: { href: 'javascript:alert(1)' } }] },
    { type: 'image', attrs: { src: 'https://example.com/tracker' } },
  ] }] };
  const richHtml = render(React.createElement(SiteText, { id: 'Hero.text_2' }), { 'Hero.text_2': 'Una palabra\n<script>alert(1)</script>' }, { styles: { 'Hero.text_2': { document: richDoc } } });
  assert.ok(richHtml.includes('<strong>palabra</strong>'));
  assert.ok(richHtml.includes('color:#C5A059') && richHtml.includes('font-size:1.5em'));
  assert.ok(richHtml.includes('&lt;script&gt;') && !richHtml.includes('<script>'));
  assert.ok(!richHtml.includes('javascript:') && !richHtml.includes('tracker'));
  const leadHtml = render(React.createElement(SiteText, { id: 'Hero.text_2' }), { 'Hero.text_2': 'Destacado' }, { styles: { 'Hero.text_2': { document: { type: 'doc', content: [{ type: 'lead', content: [{ type: 'paragraph', content: [{ type: 'text', text: 'Destacado' }] }] }] } } } });
  assert.ok(leadHtml.includes('font-size:1.25em') && leadHtml.includes('Destacado'));
  assert.ok(!JSON.stringify(definitions).match(/bd socks/i));
  const { default: CampaignBanner } = await server.ssrLoadModule('/src/components/CampaignBanner.tsx');
  const banner = { src: '/banner.webp', alt: 'Campaña', link_url: 'https://example.com/catalogo', mobile_src: '/mobile.webp' };
  const renderBanner = (image) => render(React.createElement(CampaignBanner), {}, { images: image ? { 'banner.1': image } : {} });
  assert.equal(renderBanner(null), '');
  const linkedBanner = renderBanner(banner);
  assert.ok(linkedBanner.includes('href="https://example.com/catalogo"'));
  assert.ok(linkedBanner.includes('srcSet="/mobile.webp"'));
  assert.ok(linkedBanner.includes('(max-width: 767px)'));
  const plainBanner = renderBanner({ ...banner, link_url: null, mobile_src: null });
  assert.ok(!plainBanner.includes('<a '));
  assert.ok(plainBanner.includes('h-[clamp(200px,56vw,360px)]'));
  assert.ok(!renderBanner({ ...banner, link_url: 'javascript:alert(1)' }).includes('<a '));
  for (const component of Object.keys(definitions)) {
    const { default: Component } = await server.ssrLoadModule(`/src/components/${component}.tsx`);
    const props = { cartCount: 0, setIsCartOpen() {}, addToCart() {}, isOpen: true, onClose() {}, cart: [], removeFromCart() {}, updateQuantity() {}, cartTotal: 0, onCheckout() {} };
    const texts = Object.fromEntries(Object.keys(definitions[component].fields).map(key => [`${component}.${key}`, `EDITADO_${component}_${key}`]));
    const output = render(React.createElement(Component, props), texts);
    assert.ok(output.includes(`EDITADO_${component}_`), `${component} debe mostrar los textos guardados`);
  }
  const { default: HelpPage } = await server.ssrLoadModule('/src/components/HelpPage.tsx');
  const helpHtml = render(React.createElement(HelpPage), { 'HelpPage.dispatch_note': 'Envío editado desde el panel', 'HelpPage.admin_email': 'consultas@example.com' });
  assert.ok(!helpHtml.includes('<details'));
  assert.ok(helpHtml.includes('Envío editado desde el panel'));
  for (const content of ['Envíos y devoluciones', 'De 1 a 3 días laborables', 'S/12 soles para pedidos inferiores a S/59.99', 'Gratis para pedidos superiores a S/60.00', '28 días', '7 días', 'No ofrecemos cambios', 'mailto:consultas@example.com']) assert.ok(helpHtml.includes(content), content);
  const hiddenPolicy = render(React.createElement(HelpPage), { 'HelpPage.return_period': '', 'HelpPage.admin_email': 'javascript:alert(1)' });
  assert.ok(!hiddenPolicy.includes('28 días') && !hiddenPolicy.includes('href="mailto:javascript:'));
  const { default: Footer } = await server.ssrLoadModule('/src/components/Footer.tsx');
  const { default: Contact } = await server.ssrLoadModule('/src/components/Contact.tsx');
  for (const Component of [Contact, Footer]) {
    const texts = { 'Contact.address': 'Av. de prueba 123', 'Contact.address_url': 'https://example.com/map' };
    const linkedAddress = render(React.createElement(Component), texts);
    assert.ok(linkedAddress.includes('Av. de prueba 123') && linkedAddress.includes('href="https://example.com/map"'));
    const noLink = render(React.createElement(Component), { ...texts, 'Contact.address_url': 'javascript:alert(1)' });
    assert.ok(noLink.includes('Av. de prueba 123') && !noLink.includes('javascript:'));
    const hiddenAddress = render(React.createElement(Component), { ...texts, 'Contact.address': '', 'Footer.text_9': 'Dirección anterior' });
    assert.ok(!hiddenAddress.includes('example.com/map') && !hiddenAddress.includes('Dirección anterior'));
    assert.ok(render(React.createElement(Component), { 'Footer.text_9': 'Dirección conservada' }).includes('Dirección conservada'));
  }
  assert.ok(render(React.createElement(Footer)).includes('href="/envios-y-devoluciones"'));
  console.log(`${Object.keys(definitions).length} componentes renderizados; ayuda, banner, valores de respaldo, ediciones y escape de HTML verificados.`);
} finally {
  await server.close();
}
