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
  const helpHtml = render(React.createElement(HelpPage), { 'HelpPage.shipping_answer': 'Envío editado desde el panel', 'HelpPage.contact_message': 'Consulta sobre tallas & envío' });
  assert.equal((helpHtml.match(/<details/g) || []).length, 10);
  assert.ok(helpHtml.includes('Envío editado desde el panel'));
  assert.ok(helpHtml.includes(encodeURIComponent('Consulta sobre tallas & envío')));
  const { default: Footer } = await server.ssrLoadModule('/src/components/Footer.tsx');
  assert.ok(render(React.createElement(Footer)).includes('href="/ayuda"'));
  console.log(`${Object.keys(definitions).length} componentes renderizados; ayuda, banner, valores de respaldo, ediciones y escape de HTML verificados.`);
} finally {
  await server.close();
}
