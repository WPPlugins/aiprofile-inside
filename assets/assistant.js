/*!
 * AiProfile assistant v1, bundled with AiProfile Inside.
 * Built by `pnpm widget:build` from src/widgets/assistant/ in the AiProfile repository.
 * Not minified, so it can be read as it runs. GPL-2.0-or-later, like the plugin.
 */
"use strict";
(() => {
  // src/widgets/assistant/dom.ts
  function h(tag, attrs, children) {
    const el = document.createElement(tag);
    if (attrs) {
      for (const key of Object.keys(attrs)) {
        const v = attrs[key];
        if (v === null || v === void 0 || v === false) continue;
        el.setAttribute(key, v === true ? "" : String(v));
      }
    }
    if (children) append(el, children);
    return el;
  }
  function append(el, children) {
    for (const c of children) {
      if (c === null || c === void 0 || c === false) continue;
      el.appendChild(typeof c === "string" ? document.createTextNode(c) : c);
    }
  }
  var SVG_NS = "http://www.w3.org/2000/svg";
  function icon(d) {
    const svg = document.createElementNS(SVG_NS, "svg");
    svg.setAttribute("viewBox", "0 0 24 24");
    svg.setAttribute("width", "24");
    svg.setAttribute("height", "24");
    svg.setAttribute("aria-hidden", "true");
    svg.setAttribute("focusable", "false");
    const path = document.createElementNS(SVG_NS, "path");
    path.setAttribute("d", d);
    path.setAttribute("fill", "none");
    path.setAttribute("stroke", "currentColor");
    path.setAttribute("stroke-width", "2");
    path.setAttribute("stroke-linecap", "round");
    path.setAttribute("stroke-linejoin", "round");
    svg.appendChild(path);
    return svg;
  }
  var ICON_CHAT = "M21 12a8 8 0 0 1-11.6 7.1L4 20.5l1.4-4.9A8 8 0 1 1 21 12z";
  var ICON_CLOSE = "M6 6l12 12M18 6L6 18";
  function addStyles(root, css, nonce) {
    const r = root;
    try {
      if (r.adoptedStyleSheets && typeof CSSStyleSheet !== "undefined" && "replaceSync" in CSSStyleSheet.prototype) {
        const sheet = new CSSStyleSheet();
        sheet.replaceSync(css);
        r.adoptedStyleSheets = r.adoptedStyleSheets.concat([sheet]);
        return;
      }
    } catch (e) {
    }
    const style = document.createElement("style");
    if (nonce) style.setAttribute("nonce", nonce);
    style.textContent = css;
    root.appendChild(style);
  }
  function applyTheme(host, theme) {
    for (const key of Object.keys(theme)) {
      host.style.setProperty(
        "--aip-" + key.replace(/[A-Z]/g, (m) => "-" + m.toLowerCase()),
        theme[key]
      );
    }
  }

  // src/widgets/assistant/contract.ts
  var FIRST_PARTY_TICKET = "aiprofile";
  var EVENT_PATH = "/api/v1/assistant/event";

  // src/widgets/assistant/config.ts
  var CONFIG_ELEMENT_ID = "aiprofile-assistant-config";
  var CONFIG_SELECTOR = `script[type="application/json"]#${CONFIG_ELEMENT_ID}`;
  var DEFAULT_API = "https://www.aiprofile.com";
  var DEFAULT_THEME = {
    primary: "#2E5A8F",
    onPrimary: "#ffffff",
    surface: "#ffffff",
    ink: "#1c1f24",
    inkMuted: "#5b6270",
    line: "#dfe3e8"
  };
  var HEX = /^#[0-9a-fA-F]{6}$/;
  function cleanTheme(raw, base) {
    const out = Object.assign({}, base);
    if (!raw || typeof raw !== "object") return out;
    const r = raw;
    for (const key of Object.keys(out)) {
      const v = r[key];
      if (typeof v === "string" && HEX.test(v)) out[key] = v;
    }
    return out;
  }
  function str(v) {
    return typeof v === "string" ? v.trim() : "";
  }
  function cleanUrl(v, page) {
    const s = str(v);
    if (!s) return null;
    try {
      const u = new URL(s, page);
      if (u.protocol === "https:") return u.href;
      if (u.protocol === "http:") {
        if (isLocalHost(u.hostname)) return u.href;
        if (page && u.origin === new URL(page).origin) return u.href;
      }
    } catch (e) {
    }
    return null;
  }
  function isLocalHost(host) {
    return host === "localhost" || host === "127.0.0.1" || host === "[::1]" || /\.(localhost|test)$/.test(host);
  }
  function cleanLang(...candidates) {
    for (const c of candidates) {
      const s = str(c).toLowerCase().split(/[-_]/)[0];
      if (/^[a-z]{2}$/.test(s)) return s;
    }
    return "en";
  }
  function normalizeConfig(raw, ctx) {
    const page = ctx.pageHref;
    const ticket = str(raw.ticket);
    if (ticket.length > 512) return null;
    let ticketUrl = cleanUrl(raw.ticketUrl, page);
    if (ctx.fromBlock && ticketUrl && !sameOrigin(page, new URL(ticketUrl).origin)) ticketUrl = null;
    if (!ticket && !ticketUrl) return null;
    const scriptHref = ctx.scriptSrc ? cleanUrl(ctx.scriptSrc) : null;
    const apiUrl = cleanUrl(raw.api) || (!ctx.fromBlock && scriptHref ? new URL(scriptHref).origin : null) || DEFAULT_API;
    const api = new URL(apiUrl).origin;
    const ownScript = (u) => !!u && (sameOrigin(page, new URL(u).origin) || !!(scriptHref && new URL(scriptHref).origin === new URL(u).origin));
    let panelUrl = cleanUrl(raw.panelUrl, page);
    if (ctx.fromBlock && panelUrl && !ownScript(panelUrl)) return null;
    if (!panelUrl) {
      if (ctx.fromBlock) return null;
      const base = scriptHref || `${api}/assistant/v1.js`;
      const u = new URL("v1-panel.js", base);
      if (ctx.panelHash) u.searchParams.set("v", ctx.panelHash);
      panelUrl = u.href;
    }
    const offsetNum = Number(raw.offset);
    const offset = Number.isFinite(offsetNum) ? Math.min(200, Math.max(0, Math.round(offsetNum))) : 20;
    const credit = raw.credit === true || raw.credit === "1" || raw.credit === "true";
    const contactsUrl = ctx.fromBlock ? cleanUrl(raw.contactsUrl, page) : null;
    const agentUrl = ctx.fromBlock ? cleanUrl(raw.agentUrl, page) : null;
    return {
      api,
      ticket,
      ticketUrl,
      panelUrl,
      position: raw.position === "left" ? "left" : "right",
      offset,
      lang: cleanLang(raw.lang, ctx.pageLang, ctx.browserLang),
      name: str(raw.name).slice(0, 120),
      privacyUrl: cleanUrl(raw.privacyUrl, page),
      theme: cleanTheme(raw.theme, DEFAULT_THEME),
      credit,
      nonce: ctx.nonce || "",
      firstParty: ticket === FIRST_PARTY_TICKET && !ctx.fromBlock && sameOrigin(page, api),
      contacts: Array.isArray(raw.contacts) && raw.contacts.length && (!ctx.fromBlock || ownScript(contactsUrl)) ? raw.contacts : null,
      contactsUrl: ctx.fromBlock && ownScript(contactsUrl) ? contactsUrl : null,
      agentUrl: ownScript(agentUrl) ? agentUrl : null
    };
  }
  function sameOrigin(page, origin) {
    if (!page) return false;
    try {
      return new URL(page).origin === origin;
    } catch (e) {
      return false;
    }
  }
  var SITE_KEY = /^[A-Za-z0-9_-]{24,64}$/;
  function siteConfigUrl(siteKey, raw, scriptSrc) {
    if (!SITE_KEY.test(siteKey)) return null;
    const script = scriptSrc ? cleanUrl(scriptSrc) : null;
    return new URL(cleanUrl(raw.api) || script || DEFAULT_API).origin + "/api/v1/assistant/site?key=" + siteKey;
  }
  function mergeSiteConfig(tag, server) {
    const s = server;
    if (!s || typeof s.ticket !== "string" || !s.ticket) return null;
    const out = { name: s.name, lang: s.lang, position: s.position };
    for (const k in tag) if (tag[k] !== void 0) out[k] = tag[k];
    out.theme = Object.assign({}, s.theme, tag.theme);
    out.ticket = s.ticket;
    out.contacts = s.contacts;
    return out;
  }
  function readRawConfig(doc, script) {
    const block = doc.querySelector(CONFIG_SELECTOR);
    if (block && block.textContent) {
      try {
        const parsed = JSON.parse(block.textContent);
        if (parsed && typeof parsed === "object")
          return { raw: parsed, fromBlock: true };
      } catch (e) {
      }
    }
    if (!script) return { raw: {}, fromBlock: false };
    const d = script.dataset;
    return {
      siteKey: d.aiprofileSite,
      raw: {
        ticket: d.ticket,
        ticketUrl: d.ticketUrl,
        api: d.api,
        panelUrl: d.panelUrl,
        position: d.position,
        offset: d.offset,
        lang: d.lang,
        name: d.name,
        privacyUrl: d.privacyUrl,
        credit: d.credit,
        theme: d.primary ? { primary: d.primary, onPrimary: d.onPrimary } : void 0
      },
      fromBlock: false
    };
  }

  // src/widgets/assistant/i18n.ts
  var UI_LANGS = ["nl", "en", "de", "fr", "es", "it"];
  function uiLang(lang) {
    return UI_LANGS.indexOf(lang) >= 0 ? lang : "en";
  }
  function frenchElides(name) {
    const n = name.trim();
    return /^[aeiouàâäéèêëîïôöùûüœæ]/i.test(n) || /^y(?![aeiouàâäéèêëîïôöùûüœæ])/i.test(n) || /^h(?:[oô]tel|[oô]pital|erbo|orlog|uil|abita|armoni|istoir|om[eé]o)/i.test(n);
  }
  function frenchOf(name) {
    return frenchElides(name) ? `d'${name}` : `de ${name}`;
  }
  function launcher(pill, close) {
    return { pill, close, open: (n) => n ? `${pill} (${n})` : pill };
  }
  var LAUNCHER_COPY = {
    nl: launcher("Vragen? Vraag het onze AI-assistent", "Chat sluiten"),
    en: launcher("Questions? Ask our AI assistant", "Close the chat"),
    de: launcher("Fragen? Fragen Sie unseren KI-Assistenten", "Chat schließen"),
    fr: launcher("Des questions ? Demandez à notre assistant IA", "Fermer le chat"),
    es: launcher("¿Preguntas? Pregunta a nuestro asistente de IA", "Cerrar el chat"),
    it: launcher("Domande? Chiedi al nostro assistente IA", "Chiudi la chat")
  };
  var SHELL_COPY = {
    nl: { title: (n) => `AI-assistent van ${n}`, ai: "Je chat met een AI-assistent, niet met een mens.", fail: "De chat laadt niet. Sluit en probeer opnieuw." },
    en: { title: (n) => `AI assistant of ${n}`, ai: "You are chatting with an AI assistant, not a person.", fail: "The chat did not load. Close and try again." },
    de: { title: (n) => `KI-Assistent von ${n}`, ai: "Sie chatten mit einem KI-Assistenten, nicht mit einem Menschen.", fail: "Der Chat lädt nicht. Schließen und erneut versuchen." },
    fr: { title: (n) => `Assistant IA ${frenchOf(n)}`, ai: "Vous discutez avec un assistant IA, pas avec une personne.", fail: "Le chat ne se charge pas. Fermez et réessayez." },
    es: { title: (n) => `Asistente de IA de ${n}`, ai: "Estás chateando con un asistente de IA, no con una persona.", fail: "El chat no carga. Cierra y vuelve a intentarlo." },
    it: { title: (n) => `Assistente IA di ${n}`, ai: "Stai chattando con un assistente IA, non con una persona.", fail: "La chat non si carica. Chiudi e riprova." }
  };

  // src/widgets/assistant/styles.ts
  var LOADER_CSS = `
:host{all:initial!important;display:block!important;position:fixed!important;bottom:0!important;right:0!important;width:0!important;height:0!important;z-index:2147483000!important;font-family:inherit!important;visibility:visible!important;opacity:1!important;transform:none!important}
*,*::before,*::after{box-sizing:border-box}
[hidden]{display:none!important}
.launcher{position:fixed;bottom:calc(var(--aip-offset,20px));right:20px;display:flex;align-items:center;gap:8px;height:56px;min-width:56px;padding:0 16px;margin:0;border:0;border-radius:28px;background:var(--aip-primary,#2E5A8F);color:var(--aip-on-primary,#fff);font-weight:600;font-size:15px;line-height:1.2;font-family:inherit;cursor:pointer;box-shadow:0 6px 20px rgba(0,0,0,.18);transition:transform .15s ease}
.launcher:hover{transform:translateY(-1px)}
.launcher:focus-visible{outline:3px solid var(--aip-primary,#2E5A8F);outline-offset:3px}
.launcher svg{flex:none;display:block}
.launcher .label{white-space:nowrap}
.launcher:not(.pill){padding:0;justify-content:center;width:56px}
.launcher:not(.pill) .label{display:none}
.launcher .i-close{display:none}
.launcher[aria-expanded="true"] .i-chat{display:none}
.launcher[aria-expanded="true"] .i-close{display:block}
:host([data-position="left"]) .launcher{right:auto;left:20px}
@media (max-width:639px){.launcher{padding:0;width:56px;justify-content:center}.launcher .label{display:none}}
@media (prefers-reduced-motion:reduce){.launcher{transition:none}}
`;
  var SHELL_CSS = `
.shell{position:fixed;bottom:calc(var(--aip-offset,20px) + 68px);right:20px;width:380px;height:600px;max-height:calc(100vh - var(--aip-offset,20px) - 92px);background:var(--aip-surface,#fff);color:var(--aip-ink,#1c1f24);border:1px solid var(--aip-line,#dfe3e8);border-radius:16px;box-shadow:0 18px 48px rgba(0,0,0,.22);overflow:hidden;font-size:15px;line-height:1.45}
:host([data-position="left"]) .shell{right:auto;left:20px}
@media (max-width:639px){.shell{left:0;right:0;bottom:0;width:auto;height:calc(100% - 24px);height:calc(100dvh - 24px);max-height:none;border-radius:16px 16px 0 0;border-bottom:0}}
.shell h2{display:flex;align-items:center;min-height:64px;margin:0;padding:0 16px;background:var(--aip-primary,#2E5A8F);color:var(--aip-on-primary,#fff);font-size:16px;font-weight:600;line-height:1.3}
.shell p{margin:14px 16px;font-size:12.5px;color:var(--aip-ink-muted,#5b6270)}
.shell i{display:inline-block;width:7px;height:7px;margin:12px 0 0 28px;border-radius:50%;background:var(--aip-ink-muted,#5b6270);opacity:.5}
.shell i+i{margin-left:4px}
.shell b{display:block;margin:0 16px;font-weight:400}
.shell b:not(:empty)~i{display:none}
`;

  // src/widgets/assistant/bridge.ts
  var PANEL_EVENT = "aiprofile-assistant-panel";

  // src/widgets/assistant/beacon.ts
  function sendEvent(api, firstParty, event) {
    try {
      fetch(api + EVENT_PATH, {
        method: "POST",
        body: JSON.stringify(event),
        mode: "cors",
        keepalive: true,
        credentials: firstParty ? "same-origin" : "omit"
      }).catch(() => void 0);
    } catch (e) {
    }
  }

  // src/widgets/assistant/loader.ts
  var GLOBAL = "AiProfileAssistant";
  var PILL_MS = 8e3;
  var ISOLATED = ["keydown", "keypress", "keyup", "beforeinput", "input"];
  var PRELOAD_MS = 2e3;
  var SHELL_MS = 12e3;
  (function() {
    if (Object.prototype.hasOwnProperty.call(window, GLOBAL)) return;
    const script = document.currentScript;
    let handle = null;
    let wantOpen = false;
    let gone = false;
    let panelScript = null;
    let host = null;
    let doOpen = null;
    let doClose = null;
    const api = Object.freeze({
      version: "1",
      open: () => doOpen && doOpen(),
      close: () => doClose && doClose()
    });
    try {
      Object.defineProperty(window, GLOBAL, {
        value: api,
        writable: false,
        configurable: false,
        enumerable: false
      });
    } catch (e) {
      return;
    }
    const found = readRawConfig(document, script);
    const scriptSrc = script ? script.src : void 0;
    const nonce = script ? script.nonce || script.getAttribute("nonce") || "" : "";
    if (found.siteKey) {
      const url = siteConfigUrl(found.siteKey, found.raw, scriptSrc);
      if (!url) return;
      fetch(url, { credentials: "omit" }).then((r) => r.ok ? r.json() : null).then((server) => {
        const raw = mergeSiteConfig(found.raw, server);
        if (raw) start(raw, false);
      }).catch(() => {
      });
    } else start(found.raw, found.fromBlock);
    function start(raw, fromBlock) {
      const config = normalizeConfig(raw, {
        fromBlock,
        pageHref: location.href,
        scriptSrc,
        pageLang: document.documentElement.getAttribute("lang") || void 0,
        browserLang: typeof navigator !== "undefined" ? navigator.language : void 0,
        nonce,
        panelHash: "9f30b96d7d07"
      });
      if (!config) return;
      const cfg = config;
      const copy = LAUNCHER_COPY[uiLang(cfg.lang)];
      const launcher2 = h("button", {
        type: "button",
        class: "launcher pill",
        "aria-haspopup": "dialog"
      });
      function setExpanded(on) {
        launcher2.setAttribute("aria-expanded", on ? "true" : "false");
        launcher2.setAttribute("aria-label", on ? copy.close : copy.open(cfg.name));
      }
      setExpanded(false);
      const chat = icon(ICON_CHAT);
      chat.setAttribute("class", "i-chat");
      const cross = icon(ICON_CLOSE);
      cross.setAttribute("class", "i-close");
      launcher2.appendChild(chat);
      launcher2.appendChild(cross);
      launcher2.appendChild(h("span", { class: "label", "aria-hidden": "true" }, [copy.pill]));
      function remove() {
        gone = true;
        wantOpen = false;
        handle = null;
        if (host && host.parentNode) host.parentNode.removeChild(host);
      }
      const sc = SHELL_COPY[uiLang(cfg.lang)];
      let shell = null;
      const note = h("b", { "aria-live": "assertive" });
      let timer;
      function stuck() {
        if (wantOpen && !handle) note.textContent = sc.fail;
      }
      function showShell(on) {
        if (on && !shell && host) {
          shell = h("div", { class: "shell", role: "dialog", "aria-labelledby": "aip-st", "aria-describedby": "aip-sa" }, [
            h("h2", { id: "aip-st" }, [cfg.name ? sc.title(cfg.name) : ""]),
            h("p", { id: "aip-sa" }, [sc.ai]),
            note,
            h("i"),
            h("i"),
            h("i")
          ]);
          host.shadowRoot.appendChild(shell);
        }
        if (shell) shell.hidden = !on;
        note.textContent = "";
        clearTimeout(timer);
        if (on) timer = setTimeout(stuck, SHELL_MS);
      }
      function mount(fn) {
        if (handle || gone || !host) return;
        handle = fn({
          host,
          root: host.shadowRoot,
          config: cfg,
          launcher: launcher2,
          onClosed: () => {
            wantOpen = false;
            setExpanded(false);
          },
          onUnavailable: remove
        });
        if (wantOpen) handle.open();
        showShell(false);
      }
      function addScript(src, mountFn) {
        const s = document.createElement("script");
        s.src = src;
        s.async = true;
        if (cfg.nonce) s.nonce = cfg.nonce;
        s.addEventListener(PANEL_EVENT, (e) => {
          const fn = e.detail;
          if (typeof fn === "function") mountFn(fn);
        });
        (document.head || document.documentElement).appendChild(s);
        return s;
      }
      function loadPanel() {
        if (panelScript || gone) return;
        const s = addScript(cfg.panelUrl, mount);
        s.addEventListener("error", () => {
          panelScript = null;
          stuck();
          if (s.parentNode) s.parentNode.removeChild(s);
        });
        panelScript = s;
      }
      doOpen = open;
      function open() {
        if (gone || !host) return;
        wantOpen = true;
        launcher2.classList.remove("pill");
        setExpanded(true);
        if (handle) handle.open();
        else {
          showShell(true);
          loadPanel();
        }
      }
      doClose = close;
      function close() {
        wantOpen = false;
        if (handle) handle.close();
        else {
          showShell(false);
          setExpanded(false);
        }
      }
      launcher2.addEventListener("click", () => {
        if (launcher2.getAttribute("aria-expanded") === "true") close();
        else open();
      });
      launcher2.addEventListener("keydown", (e) => {
        if (e.key === "Escape" && wantOpen && !handle) close();
      });
      launcher2.addEventListener("pointerenter", loadPanel);
      launcher2.addEventListener("focus", loadPanel);
      function draw() {
        if (host || gone) return;
        const el = document.createElement("aiprofile-assistant");
        el.setAttribute("data-position", cfg.position);
        const root = el.attachShadow({ mode: "open" });
        for (const type of ISOLATED) root.addEventListener(type, (e) => e.stopPropagation());
        addStyles(root, LOADER_CSS + SHELL_CSS, cfg.nonce);
        applyTheme(el, cfg.theme);
        el.style.setProperty("--aip-offset", cfg.offset + "px");
        root.appendChild(launcher2);
        host = el;
        document.body.appendChild(el);
        setTimeout(() => launcher2.classList.remove("pill"), PILL_MS);
        const preload = () => {
          const c = navigator.connection;
          if (!(c && (c.saveData || /2g/.test(c.effectiveType || "")))) loadPanel();
        };
        const idle = () => typeof requestIdleCallback == "function" ? requestIdleCallback(preload, { timeout: PRELOAD_MS }) : setTimeout(preload, PRELOAD_MS / 2);
        if (document.readyState == "complete") idle();
        else addEventListener("load", idle);
        const stackSrc = cfg.contactsUrl || scriptSrc && new URL("v1-contacts.js?v=", scriptSrc).href;
        if (cfg.contacts && stackSrc)
          addScript(stackSrc, (fn) => fn({ root, config: cfg, launcher: launcher2 }));
        const agentSrc = cfg.agentUrl || !fromBlock && scriptSrc && new URL("v1-agent.js?v=", scriptSrc).href;
        if ((document.modelContext || navigator.modelContext) && agentSrc)
          addScript(agentSrc, (fn) => fn({ config: cfg }));
        if (cfg.ticket)
          sendEvent(cfg.api, cfg.firstParty, {
            event: "launcher_shown",
            ticket: cfg.ticket,
            lang: cfg.lang,
            // Only the first segment ("/blog" of "/blog/my-post"): a full path
            // can carry a name or an id, and this runs on every page view.
            pagePath: "/" + location.pathname.split("/")[1]
          });
      }
      if (document.body) draw();
      else document.addEventListener("DOMContentLoaded", draw);
    }
  })();
})();
