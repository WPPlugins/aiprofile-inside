/*!
 * AiProfile assistant contacts v1, bundled with AiProfile Inside.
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

  // src/widgets/assistant/contract.ts
  var EVENT_PATH = "/api/v1/assistant/event";
  var CONTACT_PATTERNS = {
    phone: /^\+[1-9][0-9]{7,14}$/,
    // Plain addresses only: nothing that could add ?subject= or a second
    // recipient to the mailto: link.
    email: /^[A-Za-z0-9._+-]{1,64}@[A-Za-z0-9-]{1,63}(\.[A-Za-z0-9-]{1,63})*\.[A-Za-z]{2,24}$/,
    whatsapp: /^[1-9][0-9]{7,14}$/,
    instagram: /^[A-Za-z0-9._]{1,30}$/
  };
  var CONTACT_PREFIX = {
    phone: "tel:",
    email: "mailto:",
    whatsapp: "https://wa.me/",
    instagram: "https://ig.me/m/"
  };
  function contactHref(channel, value) {
    if (typeof channel !== "string" || typeof value !== "string") return null;
    if (!Object.prototype.hasOwnProperty.call(CONTACT_PATTERNS, channel)) return null;
    const ch = channel;
    return CONTACT_PATTERNS[ch].test(value) ? CONTACT_PREFIX[ch] + value : null;
  }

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

  // src/widgets/assistant/channels.ts
  var ORDER = ["whatsapp", "phone", "email", "instagram"];
  var NEW_TAB = { whatsapp: true, instagram: true };
  var ICONS = {
    phone: "M5 4h4l2 5l-2.5 1.5a11 11 0 0 0 5 5l1.5-2.5l5 2v4a2 2 0 0 1-2 2a16 16 0 0 1-15-15a2 2 0 0 1 2-2",
    email: "M3 7a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2v10a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2zM3 7l9 6l9-6",
    whatsapp: "M3 21l1.65-3.8a9 9 0 1 1 3.4 2.9L3 21M9 10a.5.5 0 0 0 1 0V9a.5.5 0 0 0-1 0v1a5 5 0 0 0 5 5h1a.5.5 0 0 0 0-1h-1a.5.5 0 0 0 0 1",
    instagram: "M4 8a4 4 0 0 1 4-4h8a4 4 0 0 1 4 4v8a4 4 0 0 1-4 4H8a4 4 0 0 1-4-4zM9 12a3 3 0 1 0 6 0a3 3 0 0 0-6 0M16.5 7.5v.01"
  };
  function contactList(raw) {
    const found = {};
    if (Array.isArray(raw)) {
      for (const c of raw) {
        if (!c || typeof c !== "object") continue;
        const { channel, value } = c;
        const href = contactHref(channel, value);
        if (href && !found[channel]) found[channel] = href;
      }
    }
    return ORDER.filter((ch) => found[ch]).map((ch) => ({ channel: ch, href: found[ch] }));
  }
  function contactLink(cfg, c, label, cls, tipCls, after) {
    const a = h("a", { class: cls + " " + cls + "-" + c.channel, href: c.href, "data-channel": c.channel });
    if (NEW_TAB[c.channel]) {
      a.setAttribute("target", "_blank");
      a.setAttribute("rel", "noopener noreferrer");
    }
    a.appendChild(icon(ICONS[c.channel]));
    a.appendChild(h("span", { class: tipCls }, [label]));
    a.addEventListener("click", () => {
      if (cfg.ticket) sendEvent(cfg.api, cfg.firstParty, { event: "contact_click", ticket: cfg.ticket, channel: c.channel });
      if (after) after();
    });
    return a;
  }

  // src/widgets/assistant/i18n.ts
  var UI_LANGS = ["nl", "en", "de", "fr", "es", "it"];
  function uiLang(lang) {
    return UI_LANGS.indexOf(lang) >= 0 ? lang : "en";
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
  var CONTACT_COPY = {
    nl: { phone: "Bellen", email: "Mailen", whatsapp: "WhatsApp", instagram: "Instagram", chat: "Chat met onze AI-assistent", group: "Neem contact op" },
    en: { phone: "Call", email: "Email", whatsapp: "WhatsApp", instagram: "Instagram", chat: "Chat with our AI assistant", group: "Get in touch" },
    de: { phone: "Anrufen", email: "E-Mail", whatsapp: "WhatsApp", instagram: "Instagram", chat: "Mit unserem KI-Assistenten chatten", group: "Kontakt aufnehmen" },
    fr: { phone: "Appeler", email: "E-mail", whatsapp: "WhatsApp", instagram: "Instagram", chat: "Discuter avec notre assistant IA", group: "Nous contacter" },
    es: { phone: "Llamar", email: "Correo", whatsapp: "WhatsApp", instagram: "Instagram", chat: "Chatea con nuestro asistente de IA", group: "Contacta con nosotros" },
    it: { phone: "Chiama", email: "E-mail", whatsapp: "WhatsApp", instagram: "Instagram", chat: "Chatta con il nostro assistente IA", group: "Contattaci" }
  };

  // src/widgets/assistant/styles.ts
  var CONTACTS_CSS = `
.stack{position:fixed;bottom:calc(var(--aip-offset,20px) + 68px);right:20px;width:56px;display:flex;flex-direction:column-reverse;align-items:center;gap:12px;margin:0;padding:0;pointer-events:none}
:host([data-position="left"]) .stack{right:auto;left:20px}
.item{position:relative;display:flex;align-items:center;justify-content:center;width:48px;height:48px;margin:0;padding:0;border:0;border-radius:24px;background:var(--aip-primary,#2E5A8F);color:var(--aip-on-primary,#fff);font:inherit;text-decoration:none;cursor:pointer;box-shadow:0 4px 14px rgba(0,0,0,.2);visibility:hidden;opacity:0;transform:translateY(10px) scale(.9);transition:opacity .16s ease,transform .16s ease,visibility 0s linear .16s}
.stack.open .item{visibility:visible;opacity:1;transform:none;transition-delay:0s;pointer-events:auto}
.item svg{flex:none;display:block}
.item:focus-visible{outline:3px solid var(--aip-primary,#2E5A8F);outline-offset:3px}
.tip{position:absolute;right:calc(100% + 10px);top:50%;transform:translateY(-50%);padding:5px 11px;border-radius:14px;background:var(--aip-surface,#fff);color:var(--aip-ink,#1c1f24);font-weight:600;font-size:14px;line-height:1.3;width:max-content;max-width:calc(100vw - 100px);box-shadow:0 2px 10px rgba(0,0,0,.18);pointer-events:none}
:host([data-position="left"]) .tip{right:auto;left:calc(100% + 10px)}
.item-whatsapp{background:#1DA851;color:#fff}
.item-instagram{background:linear-gradient(45deg,#F58529,#DD2A7B 55%,#8134AF);color:#fff}
.ctip{display:none;right:calc(100% + 6px)}
:host([data-position="left"]) .ctip{right:auto;left:calc(100% + 6px)}
.launcher.out .ctip{display:block}
@media (min-width:640px){.launcher.pill .ctip{display:none}}
@media (hover:hover){.stack.open .item:hover{transform:translateY(-1px)}}
@media (prefers-reduced-motion:reduce){.item{transition:none}}
`;

  // src/widgets/assistant/bridge.ts
  var PANEL_EVENT = "aiprofile-assistant-panel";

  // src/widgets/assistant/contacts.ts
  var LEAVE_MS = 350;
  var mountContacts = (o) => {
    const { root, launcher: launcher2 } = o;
    const cfg = o.config;
    const list = contactList(cfg.contacts);
    if (!list.length || root.querySelector(".stack")) return;
    const copy = CONTACT_COPY[uiLang(cfg.lang)];
    addStyles(root, CONTACTS_CSS, cfg.nonce);
    const stack = h("div", { class: "stack", role: "group", "aria-label": copy.group });
    for (const c of list) stack.appendChild(contactLink(cfg, c, copy[c.channel], "item", "tip", () => fold(false)));
    root.insertBefore(stack, launcher2.nextSibling);
    launcher2.appendChild(h("span", { class: "tip ctip", "aria-hidden": "true" }, [copy.chat]));
    let open = false;
    let hovering = false;
    let leaveTimer;
    let refocus = false;
    const panelOpen = () => launcher2.getAttribute("aria-expanded") === "true";
    function fold(on) {
      clearTimeout(leaveTimer);
      open = on;
      stack.classList.toggle("open", on);
      launcher2.classList.toggle("out", on);
    }
    function enter(e) {
      if (e.pointerType !== "mouse") return;
      hovering = true;
      clearTimeout(leaveTimer);
      if (!open && !panelOpen()) fold(true);
    }
    function leave(e) {
      if (e.pointerType !== "mouse") return;
      hovering = false;
      clearTimeout(leaveTimer);
      if (open) leaveTimer = setTimeout(() => fold(false), LEAVE_MS);
    }
    for (const el of [launcher2, stack]) {
      el.addEventListener("pointerenter", enter);
      el.addEventListener("pointerleave", leave);
    }
    const mine = (t) => t === launcher2 || t instanceof Node && stack.contains(t);
    root.addEventListener("keydown", (e) => {
      if (e.key === "Escape" && open && mine(e.target)) {
        fold(false);
        refocus = true;
        launcher2.focus();
        refocus = false;
      }
    });
    root.addEventListener("focusin", (e) => {
      const t = e.target;
      if (refocus || open || panelOpen() || !mine(t)) return;
      let visible = true;
      try {
        visible = t !== launcher2 || launcher2.matches(":focus-visible");
      } catch (e2) {
      }
      if (visible) fold(true);
    });
    root.addEventListener("focusout", () => {
      setTimeout(() => {
        if (open && !hovering && !mine(root.activeElement)) fold(false);
      }, 0);
    });
    new MutationObserver(() => {
      if (open && panelOpen()) fold(false);
    }).observe(launcher2, { attributes: true, attributeFilter: ["aria-expanded"] });
  };
  var me = document.currentScript;
  if (me) me.dispatchEvent(new CustomEvent(PANEL_EVENT, { detail: mountContacts }));
})();
