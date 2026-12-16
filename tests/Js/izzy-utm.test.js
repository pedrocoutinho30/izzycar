// node --test tests/Js
const test = require('node:test');
const assert = require('node:assert');
const U = require('../../public/js/izzy-utm.js');

const DAY = 24 * 60 * 60 * 1000;
const T0 = Date.UTC(2026, 11, 1);
const ctx = (now = T0, extra = {}) => Object.assign({ now, landing: '/simulador-custos', referrer: 'https://facebook.com/' }, extra);

test('A: captura todos os parâmetros do Facebook', () => {
    const p = U.parseParams('?utm_source=facebook&utm_medium=social&utm_campaign=simulador_importacao&utm_content=grupo_bmw');
    const f = U.toFields(U.update(null, p, ctx()));
    assert.strictEqual(f.utm_source, 'facebook');
    assert.strictEqual(f.utm_medium, 'social');
    assert.strictEqual(f.utm_campaign, 'simulador_importacao');
    assert.strictEqual(f.utm_content, 'grupo_bmw');
    assert.strictEqual(f.utm_term, '');
    assert.strictEqual(f.first_utm_source, 'facebook');
    assert.strictEqual(f.landing_page, '/simulador-custos');
    assert.strictEqual(f.referrer, 'https://facebook.com/');
    assert.ok(f.first_at);
});

test('A: gclid e fbclid são capturados', () => {
    const f = U.toFields(U.update(null, U.parseParams('?gclid=abc&fbclid=xyz'), ctx()));
    assert.strictEqual(f.gclid, 'abc');
    assert.strictEqual(f.fbclid, 'xyz');
});

test('B: navegação interna sem parâmetros não perde a origem', () => {
    const s1 = U.update(null, U.parseParams('?utm_source=facebook&utm_medium=social'), ctx());
    const s2 = U.update(s1, U.parseParams(''), ctx(T0 + 1000, { landing: '/viaturas' }));
    assert.deepStrictEqual(s2, s1);
    assert.strictEqual(U.toFields(s2).utm_source, 'facebook');
});

test('C: visita direta não inventa origem', () => {
    const s = U.update(null, U.parseParams(''), ctx());
    assert.strictEqual(s, null);
    const f = U.toFields(s);
    assert.ok(Object.values(f).every((v) => v === ''));
});

test('D: nova campanha mantém a primeira origem e atualiza a última', () => {
    const s1 = U.update(null, U.parseParams('?utm_source=facebook&utm_medium=social&utm_campaign=a'), ctx());
    const s2 = U.update(s1, U.parseParams('?utm_source=google&utm_medium=cpc&utm_campaign=b'), ctx(T0 + 5 * DAY, { landing: '/outra' }));
    const f = U.toFields(s2);
    assert.strictEqual(f.first_utm_source, 'facebook');
    assert.strictEqual(f.first_utm_campaign, 'a');
    assert.strictEqual(f.utm_source, 'google');
    assert.strictEqual(f.utm_campaign, 'b');
    assert.strictEqual(f.landing_page, '/simulador-custos'); // primeira página mantém-se
    assert.strictEqual(f.first_at, s1.first_at);
});

test('a nova campanha não herda campos da anterior (utm_term antigo desaparece da última)', () => {
    const s1 = U.update(null, U.parseParams('?utm_source=google&utm_term=bmw'), ctx());
    const s2 = U.update(s1, U.parseParams('?utm_source=facebook'), ctx(T0 + DAY));
    assert.strictEqual(U.toFields(s2).utm_term, '');
});

test('validade de 30 dias: depois de expirar volta a ser primeira origem', () => {
    const s1 = U.update(null, U.parseParams('?utm_source=facebook'), ctx());
    const dentro = U.update(s1, U.parseParams(''), ctx(T0 + 29 * DAY));
    assert.strictEqual(U.toFields(dentro).utm_source, 'facebook');
    const fora = U.update(s1, U.parseParams(''), ctx(T0 + 31 * DAY));
    assert.strictEqual(fora, null);
    const nova = U.update(s1, U.parseParams('?utm_source=google'), ctx(T0 + 31 * DAY));
    assert.strictEqual(U.toFields(nova).first_utm_source, 'google');
});

test('segurança: valores longos truncados e emails ignorados', () => {
    const p = U.parseParams('?utm_source=' + 'x'.repeat(500) + '&utm_campaign=joao@exemplo.pt');
    assert.strictEqual(p.utm_source.length, 150);
    assert.strictEqual(p.utm_campaign, undefined);
});
