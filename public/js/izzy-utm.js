/*
 * Origem do visitante (UTM, gclid, fbclid) para o simulador de custos.
 *
 * - First touch: primeira campanha identificada (nunca é substituída enquanto a validade não acabar).
 * - Last touch: campanha identificada mais recente. Uma visita direta (sem parâmetros) não apaga nada
 *   e não inventa valores.
 * - Validade: 30 dias. Só persiste em localStorage com "Aceitar todos" no aviso de cookies; sem
 *   consentimento, a origem só vive na página atual (chega para quem aterra já no simulador).
 * - Preenche os inputs [data-utm-field] dos formulários [data-utm-form] antes do envio.
 *
 * A lógica é feita de funções puras (testadas em tests/Js/izzy-utm.test.js, `node --test tests/Js`).
 */
(function (root) {
    'use strict';

    var KEYS = ['utm_source', 'utm_medium', 'utm_campaign', 'utm_content', 'utm_term'];
    var CLICK_IDS = ['gclid', 'fbclid'];
    var STORAGE_KEY = 'izzy_attribution';
    var TTL_MS = 30 * 24 * 60 * 60 * 1000;
    var MAX = 150;

    function clean(v) {
        if (typeof v !== 'string') return '';
        v = v.trim().slice(0, MAX);
        return v.indexOf('@') === -1 ? v : ''; // um email num UTM é dado pessoal: ignorar
    }

    /** Lê os parâmetros conhecidos de uma query string. */
    function parseParams(search) {
        var out = {}, usp;
        try { usp = new URLSearchParams(search || ''); } catch (e) { return out; }
        KEYS.concat(CLICK_IDS).forEach(function (k) {
            var v = clean(usp.get(k) || '');
            if (v) out[k] = v;
        });
        return out;
    }

    function pick(src, keys) {
        var out = {};
        keys.forEach(function (k) { if (src && src[k]) out[k] = src[k]; });
        return out;
    }

    function isExpired(state, now) {
        return !state || typeof state.expires !== 'number' || state.expires <= now;
    }

    /**
     * Novo estado a partir do anterior e da visita atual.
     * ctx: { now (ms), landing (caminho), referrer (externo ou '') }
     */
    function update(state, params, ctx) {
        if (isExpired(state, ctx.now)) state = null;
        if (!Object.keys(params).length) return state; // visita direta: mantém (ou continua sem nada)

        var last = pick(params, KEYS.concat(CLICK_IDS));
        if (!state) {
            return {
                first: pick(params, KEYS),
                last: last,
                landing_page: ctx.landing || '',
                referrer: ctx.referrer || '',
                first_at: new Date(ctx.now).toISOString(),
                expires: ctx.now + TTL_MS
            };
        }
        return {
            first: state.first, // a primeira origem nunca é substituída
            last: last,
            landing_page: state.landing_page,
            referrer: state.referrer,
            first_at: state.first_at,
            expires: ctx.now + TTL_MS
        };
    }

    /** Estado → valores dos campos do formulário (vazios quando não há origem). */
    function toFields(state) {
        var f = { landing_page: '', referrer: '', first_at: '', gclid: '', fbclid: '' };
        KEYS.forEach(function (k) { f[k] = ''; f['first_' + k] = ''; });
        if (!state) return f;
        KEYS.forEach(function (k) {
            f[k] = (state.last && state.last[k]) || '';
            f['first_' + k] = (state.first && state.first[k]) || '';
        });
        CLICK_IDS.forEach(function (k) { f[k] = (state.last && state.last[k]) || ''; });
        f.landing_page = state.landing_page || '';
        f.referrer = state.referrer || '';
        f.first_at = state.first_at || '';
        return f;
    }

    var api = { parseParams: parseParams, update: update, toFields: toFields, STORAGE_KEY: STORAGE_KEY, TTL_MS: TTL_MS };

    if (typeof module !== 'undefined' && module.exports) { module.exports = api; return; }
    if (!root.document) return;

    // ---- Browser ----
    var doc = root.document;
    var memory = null;

    function consented() {
        try { return root.localStorage.getItem('cookies_choice') === 'all'; } catch (e) { return false; }
    }
    function read() {
        try { return JSON.parse(root.localStorage.getItem(STORAGE_KEY)); } catch (e) { return null; }
    }
    function write(state) {
        try {
            if (state) root.localStorage.setItem(STORAGE_KEY, JSON.stringify(state));
        } catch (e) { /* storage indisponível: segue só em memória */ }
    }
    function externalReferrer() {
        try {
            var r = new URL(doc.referrer);
            return r.host && r.host !== root.location.host ? r.origin + r.pathname : '';
        } catch (e) { return ''; }
    }

    function capture() {
        if (!consented()) {
            try { root.localStorage.removeItem(STORAGE_KEY); } catch (e) {}
        }
        var previous = consented() ? read() : null;
        memory = update(previous, parseParams(root.location.search), {
            now: Date.now(),
            landing: root.location.pathname,
            referrer: externalReferrer()
        });
        if (consented()) write(memory);
    }

    function fill(form) {
        var values = toFields(memory);
        form.querySelectorAll('[data-utm-field]').forEach(function (input) {
            input.value = values[input.getAttribute('data-utm-field')] || '';
        });
    }

    function init() {
        capture();
        doc.querySelectorAll('form[data-utm-form]').forEach(function (form) {
            fill(form);
            form.addEventListener('submit', function () { fill(form); }); // garante o valor mais recente
        });
        var accept = doc.getElementById('acceptAll');
        if (accept) accept.addEventListener('click', function () { write(memory); }); // consentimento dado agora
    }

    if (doc.readyState === 'loading') doc.addEventListener('DOMContentLoaded', init); else init();
    root.IzzyUtm = api;
})(typeof window !== 'undefined' ? window : this);
