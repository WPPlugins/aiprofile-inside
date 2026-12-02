/*!
 * AiProfile assistant panel v1, bundled with AiProfile Inside.
 * Built by `pnpm widget:build` from src/widgets/assistant/ in the AiProfile repository.
 * Not minified, so it can be read as it runs. GPL-2.0-or-later, like the plugin.
 */
"use strict";
(() => {
  var __defProp = Object.defineProperty;
  var __defProps = Object.defineProperties;
  var __getOwnPropDescs = Object.getOwnPropertyDescriptors;
  var __getOwnPropSymbols = Object.getOwnPropertySymbols;
  var __hasOwnProp = Object.prototype.hasOwnProperty;
  var __propIsEnum = Object.prototype.propertyIsEnumerable;
  var __defNormalProp = (obj, key, value) => key in obj ? __defProp(obj, key, { enumerable: true, configurable: true, writable: true, value }) : obj[key] = value;
  var __spreadValues = (a, b) => {
    for (var prop in b || (b = {}))
      if (__hasOwnProp.call(b, prop))
        __defNormalProp(a, prop, b[prop]);
    if (__getOwnPropSymbols)
      for (var prop of __getOwnPropSymbols(b)) {
        if (__propIsEnum.call(b, prop))
          __defNormalProp(a, prop, b[prop]);
      }
    return a;
  };
  var __spreadProps = (a, b) => __defProps(a, __getOwnPropDescs(b));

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
  var ICON_CLOSE = "M6 6l12 12M18 6L6 18";
  var ICON_SEND = "M4 12l16-8-6 16-2.5-6.5z";
  var ICON_THUMB = "M7 11v8a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1v-7a1 1 0 0 1 1-1h3a4 4 0 0 0 4-4V6a2 2 0 0 1 4 0v5h3a2 2 0 0 1 2 2l-1 5a2 3 0 0 1-2 2h-7a3 3 0 0 1-3-3";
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
  var EVENT_PATH = "/api/v1/assistant/event";
  var API_PATHS = {
    session: "/api/v1/assistant/session",
    message: "/api/v1/assistant/message",
    lead: "/api/v1/assistant/lead",
    feedback: "/api/v1/assistant/feedback",
    event: EVENT_PATH
  };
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
  var AssistantApiError = class extends Error {
    constructor(status, code) {
      super(code);
      this.status = status;
      this.code = code;
      this.name = "AssistantApiError";
    }
  };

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

  // src/widgets/assistant/config.ts
  var CONFIG_ELEMENT_ID = "aiprofile-assistant-config";
  var CONFIG_SELECTOR = `script[type="application/json"]#${CONFIG_ELEMENT_ID}`;
  var PRIVACY_URL_PATH = "/privacy";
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
  function aiprofilePrivacyUrl(api) {
    return api + PRIVACY_URL_PATH;
  }
  function ownPrivacyUrl(api, lang) {
    return lang === "en" ? api + PRIVACY_URL_PATH : api + "/" + lang + PRIVACY_URL_PATH;
  }

  // src/widgets/assistant/client.ts
  function requestCredentials(firstParty) {
    return firstParty === true ? "same-origin" : "omit";
  }
  var KNOWN_CODES = [
    "bad_request",
    "invalid_text",
    "no_contact",
    "invalid_phone",
    "invalid_email",
    "invalid_name",
    "invalid_question",
    "no_consent",
    "ticket_expired",
    "ticket_invalid",
    "session_expired",
    "session_invalid",
    "no_pro",
    "not_own_site",
    "origin_mismatch",
    "disabled",
    "lead_not_allowed",
    "not_found",
    "rate_limited",
    "conversation_limit",
    "business_limit",
    "too_many_conversations",
    "lead_limit",
    "server_error"
  ];
  function codeFrom(status, body) {
    const c = body && typeof body === "object" ? body.error : void 0;
    if (typeof c === "string" && KNOWN_CODES.indexOf(c) >= 0) return c;
    if (status === 402) return "no_pro";
    if (status === 403) return "not_own_site";
    if (status === 429) return "rate_limited";
    if (status === 503) return "disabled";
    if (status >= 400 && status < 500) return "bad_request";
    return "server_error";
  }
  function createHttpClient(opts) {
    const doFetch = opts.fetch || ((url, init) => fetch(url, init));
    const timeoutMs = opts.timeoutMs || 2e4;
    const credentials = requestCredentials(opts.firstParty);
    async function request(url, init) {
      const ctrl = typeof AbortController !== "undefined" ? new AbortController() : null;
      const timer = ctrl ? setTimeout(() => ctrl.abort(), timeoutMs) : null;
      let res;
      try {
        res = await doFetch(url, __spreadProps(__spreadValues({}, init), {
          credentials,
          mode: "cors",
          signal: ctrl ? ctrl.signal : void 0
        }));
      } catch (e) {
        throw new AssistantApiError(0, "server_error");
      } finally {
        if (timer) clearTimeout(timer);
      }
      let body = null;
      try {
        body = await res.json();
      } catch (e) {
        body = null;
      }
      if (!res.ok) throw new AssistantApiError(res.status, codeFrom(res.status, body));
      if (!body || typeof body !== "object") throw new AssistantApiError(res.status, "server_error");
      return body;
    }
    function post(path, payload) {
      return request(opts.api + path, {
        method: "POST",
        headers: { "Content-Type": "text/plain;charset=UTF-8" },
        body: JSON.stringify(payload)
      });
    }
    return {
      openSession: (req) => post(API_PATHS.session, req),
      sendMessage: (req) => post(API_PATHS.message, req),
      sendLead: (req) => post(API_PATHS.lead, req),
      sendFeedback: (req) => post(API_PATHS.feedback, req),
      async refreshTicket() {
        if (!opts.ticketUrl) return null;
        try {
          const body = await request(opts.ticketUrl, { method: "GET" });
          return typeof body.ticket === "string" && body.ticket ? body.ticket : null;
        } catch (e) {
          return null;
        }
      }
    };
  }

  // src/widgets/assistant/conversation.ts
  var UNAVAILABLE = [
    "no_pro",
    "not_own_site",
    "origin_mismatch",
    "disabled",
    "ticket_invalid",
    "ticket_expired"
  ];
  var COUNTED = [
    "rate_limited",
    "conversation_limit",
    "business_limit",
    "server_error"
  ];
  function failureOf(err) {
    if (!(err instanceof AssistantApiError)) return "error";
    if (UNAVAILABLE.indexOf(err.code) >= 0 || err.status === 402 || err.status === 403 || err.status === 503) {
      return "unavailable";
    }
    if (err.code === "conversation_limit" || err.code === "business_limit") return "limit_reached";
    if (err.code === "too_many_conversations") return "too_many_conversations";
    if (err.status === 429) return "rate_limited";
    return "error";
  }
  function isSessionGone(err) {
    return err instanceof AssistantApiError && (err.code === "session_expired" || err.code === "session_invalid");
  }
  function isCountedTurn(err) {
    return err instanceof AssistantApiError && err.status >= 400 && COUNTED.indexOf(err.code) >= 0 && (err.code !== "server_error" || err.status >= 500);
  }
  function createConversation(opts) {
    let ticket = opts.ticket;
    let session = null;
    let turned = false;
    async function openSession() {
      let refreshed = false;
      if (!ticket) {
        const first = await opts.api.refreshTicket();
        if (!first) throw new AssistantApiError(401, "ticket_invalid");
        ticket = first;
        refreshed = true;
      }
      const req = () => opts.api.openSession({ ticket, lang: opts.lang, pagePath: opts.pagePath });
      let fresh;
      try {
        fresh = await req();
      } catch (err) {
        if (refreshed || !(err instanceof AssistantApiError) || err.code !== "ticket_expired")
          throw err;
        const next = await opts.api.refreshTicket();
        if (!next) throw err;
        ticket = next;
        fresh = await req();
      }
      session = fresh;
      turned = false;
      return fresh;
    }
    async function turn(text) {
      try {
        const reply = await opts.api.sendMessage({
          session: session.session,
          text
        });
        turned = true;
        return reply;
      } catch (err) {
        if (isCountedTurn(err)) turned = true;
        throw err;
      }
    }
    return {
      async start() {
        try {
          return { ok: true, session: await openSession() };
        } catch (err) {
          return { ok: false, reason: failureOf(err) };
        }
      },
      async send(text) {
        try {
          if (!session) await openSession();
          try {
            return { ok: true, reply: await turn(text) };
          } catch (err) {
            if (!isSessionGone(err)) throw err;
            await openSession();
            return { ok: true, reply: await turn(text) };
          }
        } catch (err) {
          return { ok: false, reason: failureOf(err) };
        }
      },
      async sendLead(lead, honeypot, elapsedMs) {
        if (!session || !turned) return { ok: false, reason: "refused" };
        try {
          await opts.api.sendLead(__spreadProps(__spreadValues({
            session: session.session
          }, lead), {
            consent: true,
            website: honeypot,
            elapsedMs
          }));
          return { ok: true };
        } catch (err) {
          if (err instanceof AssistantApiError) {
            switch (err.code) {
              case "invalid_phone":
              case "invalid_email":
              case "invalid_name":
              case "invalid_question":
              case "no_contact":
              case "no_consent":
                return { ok: false, reason: err.code };
              case "lead_limit":
              case "lead_not_allowed":
              case "session_expired":
              case "session_invalid":
                return { ok: false, reason: "refused" };
            }
          }
          const f = failureOf(err);
          return {
            ok: false,
            reason: f === "limit_reached" || f === "too_many_conversations" ? "rate_limited" : f
          };
        }
      },
      canLead: () => session !== null && turned,
      token: () => session ? session.session : null,
      async sendFeedback(token, messageId, vote) {
        try {
          await opts.api.sendFeedback({ session: token, messageId, vote });
          return true;
        } catch (e) {
          return false;
        }
      }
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
  function frenchThat(name) {
    return frenchElides(name) ? `qu'${name}` : `que ${name}`;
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
  var PANEL_COPY = {
    nl: {
      businessFallback: "dit bedrijf",
      title: (n) => `AI-assistent van ${n}`,
      close: "Sluiten",
      noticeBefore: (n) => `Je chat met een AI-assistent, niet met een mens. AiProfile verwerkt je berichten voor ${n} om je vraag te beantwoorden. Meer hierover in de privacyverklaring van `,
      noticeBusinessLink: (n) => n,
      noticeAnd: " en van ",
      noticeAiprofileLink: "AiProfile",
      noticeAfter: ".",
      inputLabel: "Je vraag",
      inputPlaceholder: "Stel je vraag",
      send: "Versturen",
      suggestionsLabel: "Voorbeeldvragen",
      thinking: "De assistent zoekt het antwoord op",
      you: "Jij",
      assistant: "Assistent",
      connecting: "Even verbinden...",
      retry: "Opnieuw proberen",
      errorGeneric: "Er ging iets mis. Probeer het zo nog eens.",
      errorTooMany: "Even te veel vragen tegelijk. Probeer het over een minuut opnieuw.",
      errorTooManyConversations: "Je hebt net veel gesprekken gestart. Probeer het over een paar minuten opnieuw.",
      errorLimit: (n) => `Ik kan nu geen vragen meer beantwoorden. Je kunt je vraag wel doorgeven aan ${n}.`,
      errorClosed: (n) => `Ik kan nu geen vragen beantwoorden. Neem rechtstreeks contact op met ${n}.`,
      passOn: "Vraag doorgeven",
      leadCta: "Ja, neem contact met me op",
      leadTitle: (n) => `Je vraag doorgeven aan ${n}`,
      leadQuestion: "Je vraag",
      leadName: "Je naam (mag leeg blijven)",
      leadPhone: "Telefoonnummer",
      leadEmail: "E-mailadres",
      leadContactHint: "Laat een telefoonnummer of e-mailadres achter. Eén van de twee is genoeg.",
      leadHealth: "Deel hier geen medische gegevens.",
      leadConsent: (n) => `Ik vind het goed dat ${n} mijn gegevens en mijn vraag krijgt om contact met me op te nemen. Mijn vraag kan, zonder mijn gegevens, met het antwoord op het openbare profiel van ${n} komen. AiProfile regelt dit voor ${n}.`,
      leadPrivacy: "Privacy",
      leadSubmit: (n) => `Stuur naar ${n}`,
      leadCancel: "Nu niet",
      leadSending: "Versturen...",
      leadThanks: (n) => `Dank je. ${n} heeft je vraag en neemt contact met je op.`,
      leadRefused: (n) => `Je vraag kon nu niet worden doorgegeven. Neem rechtstreeks contact op met ${n}.`,
      errNoContact: "Vul een telefoonnummer of een e-mailadres in.",
      errPhone: "Dit telefoonnummer klopt niet. Zet je landnummer ervoor, zoals +31 of +32.",
      errEmail: "Dit e-mailadres klopt niet.",
      errName: "Vul een naam in van 2 tot 80 tekens, zonder links, of laat het vak leeg.",
      errQuestion: "Schrijf je vraag in 8 tot 300 tekens, zonder links.",
      errConsent: (n) => `Vink aan dat ${n} je gegevens mag krijgen.`,
      credit: "Mogelijk gemaakt door AiProfile",
      ownNoticeBefore: "Je chat met een AI-assistent, niet met een mens. We gebruiken je berichten om je vraag te beantwoorden. Meer hierover in onze ",
      ownNoticeLink: "privacyverklaring",
      ownNoticeAfter: ".",
      ownLeadConsent: (n) => `Ik vind het goed dat ${n} mijn gegevens en mijn vraag gebruikt om contact met me op te nemen.`,
      ownLeadPrivacy: "Privacyverklaring",
      feedbackLabel: "Had je iets aan dit antwoord?",
      feedbackUp: "Goed antwoord",
      feedbackDown: "Geen goed antwoord"
    },
    en: {
      businessFallback: "this business",
      title: (n) => `AI assistant of ${n}`,
      close: "Close",
      noticeBefore: (n) => `You are chatting with an AI assistant, not a person. AiProfile processes your messages for ${n} to answer your question. More in the privacy statement of `,
      noticeBusinessLink: (n) => n,
      noticeAnd: " and of ",
      noticeAiprofileLink: "AiProfile",
      noticeAfter: ".",
      inputLabel: "Your question",
      inputPlaceholder: "Ask your question",
      send: "Send",
      suggestionsLabel: "Example questions",
      thinking: "The assistant is looking up the answer",
      you: "You",
      assistant: "Assistant",
      connecting: "Connecting...",
      retry: "Try again",
      errorGeneric: "Something went wrong. Please try again in a moment.",
      errorTooMany: "Too many questions at once. Please try again in a minute.",
      errorTooManyConversations: "You've started a lot of conversations just now. Please try again in a few minutes.",
      errorLimit: (n) => `I can't answer more questions right now. You can still pass your question on to ${n}.`,
      errorClosed: (n) => `I can't answer questions right now. Please contact ${n} directly.`,
      passOn: "Pass my question on",
      leadCta: "Yes, get in touch with me",
      leadTitle: (n) => `Pass your question on to ${n}`,
      leadQuestion: "Your question",
      leadName: "Your name (optional)",
      leadPhone: "Phone number",
      leadEmail: "Email address",
      leadContactHint: "Leave a phone number or an email address. One of the two is enough.",
      leadHealth: "Please don't share medical details here.",
      leadConsent: (n) => `I agree that ${n} receives my details and my question to contact me. My question may appear, without my details, with its answer on the public profile of ${n}. AiProfile handles this for ${n}.`,
      leadPrivacy: "Privacy",
      leadSubmit: (n) => `Send to ${n}`,
      leadCancel: "Not now",
      leadSending: "Sending...",
      leadThanks: (n) => `Thank you. ${n} has your question and will contact you.`,
      leadRefused: (n) => `Your question could not be passed on right now. Please contact ${n} directly.`,
      errNoContact: "Fill in a phone number or an email address.",
      errPhone: "This phone number does not look right. Put your country code in front, like +44 or +31.",
      errEmail: "This email address does not look right.",
      errName: "Fill in a name of 2 to 80 characters, without links, or leave it empty.",
      errQuestion: "Write your question in 8 to 300 characters, without links.",
      errConsent: (n) => `Tick the box so ${n} may receive your details.`,
      credit: "Powered by AiProfile",
      ownNoticeBefore: "You are chatting with an AI assistant, not a person. We use your messages to answer your question. More in our ",
      ownNoticeLink: "privacy statement",
      ownNoticeAfter: ".",
      ownLeadConsent: (n) => `I agree that ${n} uses my details and my question to contact me.`,
      ownLeadPrivacy: "Privacy statement",
      feedbackLabel: "Was this answer helpful?",
      feedbackUp: "Helpful answer",
      feedbackDown: "Not a helpful answer"
    },
    de: {
      businessFallback: "dieses Unternehmen",
      title: (n) => `KI-Assistent von ${n}`,
      close: "Schließen",
      noticeBefore: (n) => `Sie chatten mit einem KI-Assistenten, nicht mit einem Menschen. AiProfile verarbeitet Ihre Nachrichten für ${n}, um Ihre Frage zu beantworten. Mehr dazu in der Datenschutzerklärung von `,
      noticeBusinessLink: (n) => n,
      noticeAnd: " und von ",
      noticeAiprofileLink: "AiProfile",
      noticeAfter: ".",
      inputLabel: "Ihre Frage",
      inputPlaceholder: "Stellen Sie Ihre Frage",
      send: "Senden",
      suggestionsLabel: "Beispielfragen",
      thinking: "Der Assistent sucht die Antwort",
      you: "Sie",
      assistant: "Assistent",
      connecting: "Verbindung wird hergestellt...",
      retry: "Erneut versuchen",
      errorGeneric: "Etwas ist schiefgelaufen. Bitte versuchen Sie es gleich noch einmal.",
      errorTooMany: "Gerade zu viele Fragen auf einmal. Bitte versuchen Sie es in einer Minute erneut.",
      errorTooManyConversations: "Sie haben gerade viele Gespräche begonnen. Bitte versuchen Sie es in ein paar Minuten erneut.",
      errorLimit: (n) => `Ich kann gerade keine weiteren Fragen beantworten. Sie können Ihre Frage aber an ${n} weitergeben.`,
      errorClosed: (n) => `Ich kann gerade keine Fragen beantworten. Bitte wenden Sie sich direkt an ${n}.`,
      passOn: "Frage weitergeben",
      leadCta: "Ja, bitte kontaktieren Sie mich",
      leadTitle: (n) => `Ihre Frage an ${n} weitergeben`,
      leadQuestion: "Ihre Frage",
      leadName: "Ihr Name (optional)",
      leadPhone: "Telefonnummer",
      leadEmail: "E-Mail-Adresse",
      leadContactHint: "Hinterlassen Sie eine Telefonnummer oder eine E-Mail-Adresse. Eines von beiden genügt.",
      leadHealth: "Bitte teilen Sie hier keine medizinischen Angaben.",
      leadConsent: (n) => `Ich bin einverstanden, dass ${n} meine Angaben und meine Frage erhält, um mich zu kontaktieren. Meine Frage kann ohne meine Angaben mit der Antwort im öffentlichen Profil von ${n} erscheinen. AiProfile übernimmt das für ${n}.`,
      leadPrivacy: "Datenschutz",
      leadSubmit: (n) => `An ${n} senden`,
      leadCancel: "Jetzt nicht",
      leadSending: "Wird gesendet...",
      leadThanks: (n) => `Danke. ${n} hat Ihre Frage und meldet sich bei Ihnen.`,
      leadRefused: (n) => `Ihre Frage konnte gerade nicht weitergegeben werden. Bitte wenden Sie sich direkt an ${n}.`,
      errNoContact: "Geben Sie eine Telefonnummer oder eine E-Mail-Adresse ein.",
      errPhone: "Diese Telefonnummer scheint nicht zu stimmen. Setzen Sie Ihre Ländervorwahl davor, zum Beispiel +49 oder +31.",
      errEmail: "Diese E-Mail-Adresse scheint nicht zu stimmen.",
      errName: "Geben Sie einen Namen mit 2 bis 80 Zeichen ohne Links ein, oder lassen Sie das Feld leer.",
      errQuestion: "Schreiben Sie Ihre Frage in 8 bis 300 Zeichen, ohne Links.",
      errConsent: (n) => `Setzen Sie das Häkchen, damit ${n} Ihre Angaben erhalten darf.`,
      credit: "Bereitgestellt von AiProfile",
      ownNoticeBefore: "Sie chatten mit einem KI-Assistenten, nicht mit einem Menschen. Wir verwenden Ihre Nachrichten, um Ihre Frage zu beantworten. Mehr dazu in unserer ",
      ownNoticeLink: "Datenschutzerklärung",
      ownNoticeAfter: ".",
      ownLeadConsent: (n) => `Ich bin einverstanden, dass ${n} meine Angaben und meine Frage verwendet, um mich zu kontaktieren.`,
      ownLeadPrivacy: "Datenschutzerklärung",
      feedbackLabel: "War diese Antwort hilfreich?",
      feedbackUp: "Hilfreiche Antwort",
      feedbackDown: "Keine hilfreiche Antwort"
    },
    fr: {
      businessFallback: "cette entreprise",
      title: (n) => `Assistant IA ${frenchOf(n)}`,
      close: "Fermer",
      noticeBefore: (n) => `Vous discutez avec un assistant IA, pas avec une personne. AiProfile traite vos messages pour ${n} afin de répondre à votre question. Plus d'informations dans les politiques de confidentialité : `,
      noticeBusinessLink: (n) => n,
      noticeAnd: " et ",
      noticeAiprofileLink: "AiProfile",
      noticeAfter: ".",
      inputLabel: "Votre question",
      inputPlaceholder: "Posez votre question",
      send: "Envoyer",
      suggestionsLabel: "Exemples de questions",
      thinking: "L'assistant cherche la réponse",
      you: "Vous",
      assistant: "Assistant",
      connecting: "Connexion...",
      retry: "Réessayer",
      errorGeneric: "Un problème est survenu. Veuillez réessayer dans un instant.",
      errorTooMany: "Trop de questions à la fois. Veuillez réessayer dans une minute.",
      errorTooManyConversations: "Vous avez démarré beaucoup de conversations à l'instant. Veuillez réessayer dans quelques minutes.",
      errorLimit: (n) => `Je ne peux plus répondre aux questions pour le moment. Vous pouvez toutefois transmettre votre question à ${n}.`,
      errorClosed: (n) => `Je ne peux pas répondre aux questions pour le moment. Veuillez contacter ${n} directement.`,
      passOn: "Transmettre ma question",
      leadCta: "Oui, contactez-moi",
      leadTitle: (n) => `Transmettre votre question à ${n}`,
      leadQuestion: "Votre question",
      leadName: "Votre nom (facultatif)",
      leadPhone: "Numéro de téléphone",
      leadEmail: "Adresse e-mail",
      leadContactHint: "Laissez un numéro de téléphone ou une adresse e-mail. L'un des deux suffit.",
      leadHealth: "Merci de ne pas partager d'informations médicales ici.",
      leadConsent: (n) => `J'accepte ${frenchThat(n)} reçoive mes coordonnées et ma question pour me contacter. Ma question peut apparaître, sans mes coordonnées, avec sa réponse sur le profil public ${frenchOf(n)}. AiProfile s'en charge pour ${n}.`,
      leadPrivacy: "Confidentialité",
      leadSubmit: (n) => `Envoyer à ${n}`,
      leadCancel: "Pas maintenant",
      leadSending: "Envoi...",
      leadThanks: (n) => `Merci. ${n} a reçu votre question et vous recontactera.`,
      leadRefused: (n) => `Votre question n'a pas pu être transmise pour le moment. Veuillez contacter ${n} directement.`,
      errNoContact: "Indiquez un numéro de téléphone ou une adresse e-mail.",
      errPhone: "Ce numéro de téléphone semble incorrect. Ajoutez votre indicatif pays, par exemple +33 ou +32.",
      errEmail: "Cette adresse e-mail semble incorrecte.",
      errName: "Indiquez un nom de 2 à 80 caractères, sans lien, ou laissez le champ vide.",
      errQuestion: "Écrivez votre question en 8 à 300 caractères, sans lien.",
      errConsent: (n) => `Cochez la case pour ${frenchThat(n)} puisse recevoir vos coordonnées.`,
      credit: "Propulsé par AiProfile",
      ownNoticeBefore: "Vous discutez avec un assistant IA, pas avec une personne. Nous utilisons vos messages pour répondre à votre question. Plus d'informations dans notre ",
      ownNoticeLink: "politique de confidentialité",
      ownNoticeAfter: ".",
      ownLeadConsent: (n) => `J'accepte ${frenchThat(n)} utilise mes coordonnées et ma question pour me contacter.`,
      ownLeadPrivacy: "Politique de confidentialité",
      feedbackLabel: "Cette réponse vous a-t-elle aidé ?",
      feedbackUp: "Réponse utile",
      feedbackDown: "Réponse pas utile"
    },
    es: {
      businessFallback: "este negocio",
      title: (n) => `Asistente de IA de ${n}`,
      close: "Cerrar",
      noticeBefore: (n) => `Estás chateando con un asistente de IA, no con una persona. AiProfile procesa tus mensajes en nombre de ${n} para responder a tu pregunta. Más información en la política de privacidad de `,
      noticeBusinessLink: (n) => n,
      noticeAnd: " y de ",
      noticeAiprofileLink: "AiProfile",
      noticeAfter: ".",
      inputLabel: "Tu pregunta",
      inputPlaceholder: "Escribe tu pregunta",
      send: "Enviar",
      suggestionsLabel: "Preguntas de ejemplo",
      thinking: "El asistente está buscando la respuesta",
      you: "Tú",
      assistant: "Asistente",
      connecting: "Conectando...",
      retry: "Reintentar",
      errorGeneric: "Algo salió mal. Vuelve a intentarlo en un momento.",
      errorTooMany: "Demasiadas preguntas a la vez. Vuelve a intentarlo en un minuto.",
      errorTooManyConversations: "Acabas de iniciar muchas conversaciones. Vuelve a intentarlo en unos minutos.",
      errorLimit: (n) => `Ahora no puedo responder más preguntas. Aun así, puedes enviar tu pregunta a ${n}.`,
      errorClosed: (n) => `Ahora no puedo responder preguntas. Ponte en contacto directamente con ${n}.`,
      passOn: "Enviar mi pregunta",
      leadCta: "Sí, que me contacten",
      leadTitle: (n) => `Envía tu pregunta a ${n}`,
      leadQuestion: "Tu pregunta",
      leadName: "Tu nombre (opcional)",
      leadPhone: "Número de teléfono",
      leadEmail: "Correo electrónico",
      leadContactHint: "Deja un número de teléfono o un correo electrónico. Con uno de los dos basta.",
      leadHealth: "No compartas datos médicos aquí.",
      leadConsent: (n) => `Acepto que ${n} reciba mis datos y mi pregunta para ponerse en contacto conmigo. Mi pregunta puede aparecer, sin mis datos, con su respuesta en el perfil público de ${n}. AiProfile se encarga de ello para ${n}.`,
      leadPrivacy: "Privacidad",
      leadSubmit: (n) => `Enviar a ${n}`,
      leadCancel: "Ahora no",
      leadSending: "Enviando...",
      leadThanks: (n) => `Gracias. ${n} tiene tu pregunta y se pondrá en contacto contigo.`,
      leadRefused: (n) => `Ahora no se ha podido enviar tu pregunta. Ponte en contacto directamente con ${n}.`,
      errNoContact: "Indica un número de teléfono o un correo electrónico.",
      errPhone: "Este número de teléfono no parece correcto. Añade el prefijo de tu país, por ejemplo +34 o +31.",
      errEmail: "Este correo electrónico no parece correcto.",
      errName: "Indica un nombre de 2 a 80 caracteres, sin enlaces, o deja el campo vacío.",
      errQuestion: "Tu pregunta debe tener entre 8 y 300 caracteres, sin enlaces.",
      errConsent: (n) => `Marca la casilla para que ${n} pueda recibir tus datos.`,
      credit: "Con la tecnología de AiProfile",
      ownNoticeBefore: "Estás chateando con un asistente de IA, no con una persona. Usamos tus mensajes para responder a tu pregunta. Más información en nuestra ",
      ownNoticeLink: "política de privacidad",
      ownNoticeAfter: ".",
      ownLeadConsent: (n) => `Acepto que ${n} use mis datos y mi pregunta para ponerse en contacto conmigo.`,
      ownLeadPrivacy: "Política de privacidad",
      feedbackLabel: "¿Te ha servido esta respuesta?",
      feedbackUp: "Respuesta útil",
      feedbackDown: "Respuesta poco útil"
    },
    it: {
      businessFallback: "questa attività",
      title: (n) => `Assistente IA di ${n}`,
      close: "Chiudi",
      noticeBefore: (n) => `Stai chattando con un assistente IA, non con una persona. AiProfile elabora i tuoi messaggi per conto di ${n} per rispondere alla tua domanda. Maggiori informazioni nell'informativa sulla privacy di `,
      noticeBusinessLink: (n) => n,
      noticeAnd: " e di ",
      noticeAiprofileLink: "AiProfile",
      noticeAfter: ".",
      inputLabel: "La tua domanda",
      inputPlaceholder: "Fai la tua domanda",
      send: "Invia",
      suggestionsLabel: "Domande di esempio",
      thinking: "L'assistente sta cercando la risposta",
      you: "Tu",
      assistant: "Assistente",
      connecting: "Connessione in corso...",
      retry: "Riprova",
      errorGeneric: "Qualcosa è andato storto. Riprova tra un momento.",
      errorTooMany: "Troppe domande insieme. Riprova tra un minuto.",
      errorTooManyConversations: "Hai appena avviato molte conversazioni. Riprova tra qualche minuto.",
      errorLimit: (n) => `Al momento non posso rispondere ad altre domande. Puoi comunque inoltrare la tua domanda a ${n}.`,
      errorClosed: (n) => `Al momento non posso rispondere alle domande. Contatta direttamente ${n}.`,
      passOn: "Inoltra la mia domanda",
      leadCta: "Sì, contattatemi",
      leadTitle: (n) => `Inoltra la tua domanda a ${n}`,
      leadQuestion: "La tua domanda",
      leadName: "Il tuo nome (facoltativo)",
      leadPhone: "Numero di telefono",
      leadEmail: "Indirizzo email",
      leadContactHint: "Lascia un numero di telefono o un indirizzo email. Basta uno dei due.",
      leadHealth: "Non condividere qui dati medici.",
      leadConsent: (n) => `Accetto che ${n} riceva i miei dati e la mia domanda per contattarmi. La mia domanda può comparire, senza i miei dati, con la risposta nel profilo pubblico di ${n}. AiProfile se ne occupa per conto di ${n}.`,
      leadPrivacy: "Privacy",
      leadSubmit: (n) => `Invia a ${n}`,
      leadCancel: "Non ora",
      leadSending: "Invio in corso...",
      leadThanks: (n) => `Grazie. ${n} ha ricevuto la tua domanda e ti contatterà.`,
      leadRefused: (n) => `Al momento non è stato possibile inoltrare la tua domanda. Contatta direttamente ${n}.`,
      errNoContact: "Inserisci un numero di telefono o un indirizzo email.",
      errPhone: "Questo numero di telefono non sembra corretto. Aggiungi il prefisso del tuo paese, per esempio +39 o +31.",
      errEmail: "Questo indirizzo email non sembra corretto.",
      errName: "Inserisci un nome da 2 a 80 caratteri, senza link, oppure lascia il campo vuoto.",
      errQuestion: "Scrivi la tua domanda tra 8 e 300 caratteri, senza link.",
      errConsent: (n) => `Spunta la casella perché ${n} possa ricevere i tuoi dati.`,
      credit: "Realizzato con AiProfile",
      ownNoticeBefore: "Stai chattando con un assistente IA, non con una persona. Usiamo i tuoi messaggi per rispondere alla tua domanda. Maggiori informazioni nella nostra ",
      ownNoticeLink: "informativa sulla privacy",
      ownNoticeAfter: ".",
      ownLeadConsent: (n) => `Accetto che ${n} usi i miei dati e la mia domanda per contattarmi.`,
      ownLeadPrivacy: "Informativa sulla privacy",
      feedbackLabel: "Questa risposta ti è stata utile?",
      feedbackUp: "Risposta utile",
      feedbackDown: "Risposta non utile"
    }
  };

  // src/widgets/assistant/lead.ts
  var LINK = /https?:\/\/|\bwww\./i;
  var CONTROL = /[\u0000-\u001f\u007f-\u009f]+/g;
  function squash(s) {
    return s.replace(/<[^>]*>/g, " ").replace(CONTROL, " ").replace(/\s+/g, " ").trim();
  }
  function cleanLeadQuestion(raw) {
    const v = squash(raw);
    return v.length >= 8 && v.length <= 300 && !LINK.test(v) ? v : null;
  }
  function cleanLeadEmail(raw) {
    const v = raw.trim().toLowerCase();
    return v.length <= 254 && /^[^\s@<>"]+@[^\s@<>"]+\.[a-z]{2,}$/.test(v) ? v : null;
  }
  function cleanLeadPhone(raw) {
    const v = raw.trim();
    if (!/^\+?[0-9 ()\-./]+$/.test(v)) return null;
    const digits = v.replace(/[^0-9]/g, "").length;
    return digits >= 6 && digits <= 15 ? v.replace(/\s+/g, " ") : null;
  }
  function validateLead(input) {
    const question = cleanLeadQuestion(input.question);
    if (!question) return { ok: false, field: "question" };
    const name = squash(input.name);
    if (name && (name.length < 2 || name.length > 80 || LINK.test(name)))
      return { ok: false, field: "name" };
    const phoneRaw = input.phone.trim();
    const emailRaw = input.email.trim();
    if (!phoneRaw && !emailRaw) return { ok: false, field: "contact" };
    const phone = phoneRaw ? cleanLeadPhone(phoneRaw) : null;
    if (phoneRaw && !phone) return { ok: false, field: "phone" };
    const email = emailRaw ? cleanLeadEmail(emailRaw) : null;
    if (emailRaw && !email) return { ok: false, field: "email" };
    if (!input.consent) return { ok: false, field: "consent" };
    const value = { question };
    if (name) value.name = name;
    if (phone) value.phone = phone;
    if (email) value.email = email;
    return { ok: true, value };
  }

  // src/widgets/assistant/styles.ts
  var PANEL_CSS = `
.panel{position:fixed;bottom:calc(var(--aip-offset,20px) + 68px);right:20px;width:380px;height:600px;max-height:calc(100vh - var(--aip-offset,20px) - 92px);display:flex;flex-direction:column;background:var(--aip-surface,#fff);color:var(--aip-ink,#1c1f24);border:1px solid var(--aip-line,#dfe3e8);border-radius:16px;box-shadow:0 18px 48px rgba(0,0,0,.22);overflow:hidden;font-size:15px;line-height:1.45;font-family:inherit;text-align:left;animation:aip-in .16s ease-out}
:host([data-position="left"]) .panel{right:auto;left:20px}
@keyframes aip-in{from{opacity:0;transform:translateY(8px)}to{opacity:1;transform:none}}
@media (max-width:639px){.panel{left:0!important;right:0!important;bottom:0;width:auto;height:calc(100% - 24px);height:calc(100dvh - 24px);max-height:none;border-radius:16px 16px 0 0;border-bottom:0}.composer{padding-bottom:calc(10px + env(safe-area-inset-bottom,0px))}}
@media (prefers-reduced-motion:reduce){.panel{animation:none}}
.head{display:flex;align-items:center;gap:10px;padding:12px 12px 12px 16px;background:var(--aip-primary,#2E5A8F);color:var(--aip-on-primary,#fff)}
.head h2{flex:1;margin:0;font-weight:600;font-size:16px;line-height:1.3;font-family:inherit;color:inherit}
.icon-btn{display:flex;align-items:center;justify-content:center;width:40px;height:40px;margin:0;padding:0;border:0;border-radius:20px;background:transparent;color:inherit;cursor:pointer}
.icon-btn:hover{background:rgba(255,255,255,.14)}
button:focus-visible,a:focus-visible,textarea:focus-visible,input:focus-visible{outline:3px solid var(--aip-primary,#2E5A8F);outline-offset:2px}
.head .icon-btn:focus-visible{outline-color:var(--aip-on-primary,#fff)}
.body{flex:1;overflow-y:auto;padding:14px 16px;display:flex;flex-direction:column;gap:10px;overscroll-behavior:contain}
.notice{margin:0;font-size:12.5px;line-height:1.45;color:var(--aip-ink-muted,#5b6270)}
a{color:var(--aip-primary,#2E5A8F);text-decoration:underline}
.log{display:flex;flex-direction:column;gap:10px}
.msg{max-width:86%;padding:9px 12px;border-radius:14px;white-space:pre-wrap;overflow-wrap:anywhere}
.msg.visitor{align-self:flex-end;background:var(--aip-primary,#2E5A8F);color:var(--aip-on-primary,#fff);border-bottom-right-radius:4px}
.msg.assistant{align-self:flex-start;background:transparent;border:1px solid var(--aip-line,#dfe3e8);border-bottom-left-radius:4px}
.msg.system{align-self:stretch;max-width:none;padding:8px 10px;border-radius:10px;background:transparent;border:1px dashed var(--aip-line,#dfe3e8);color:var(--aip-ink-muted,#5b6270);font-size:14px}

.fb{display:flex;gap:2px;margin-top:4px}
.fb-btn{display:flex;align-items:center;justify-content:center;width:32px;height:32px;margin:0;padding:0;border:0;border-radius:16px;background:transparent;color:var(--aip-ink-muted,#5b6270);cursor:pointer}
.fb-btn svg{width:18px;height:18px}
.fb-down svg{transform:scaleY(-1)}
.fb-btn[aria-pressed="true"]{color:var(--aip-primary,#2E5A8F);background:color-mix(in srgb,var(--aip-primary,#2E5A8F) 14%,transparent);box-shadow:inset 0 0 0 1px var(--aip-primary,#2E5A8F)}
@media (hover:hover){.fb-btn:hover{color:var(--aip-primary,#2E5A8F)}}
.typing{align-self:flex-start;display:flex;gap:4px;padding:12px}
.typing i{width:7px;height:7px;border-radius:50%;background:var(--aip-ink-muted,#5b6270);opacity:.5;animation:aip-dot 1s infinite ease-in-out}
.typing i:nth-child(2){animation-delay:.15s}.typing i:nth-child(3){animation-delay:.3s}
@keyframes aip-dot{0%,100%{opacity:.25}50%{opacity:.9}}
@media (prefers-reduced-motion:reduce){.typing i{animation:none}}
.chips{display:flex;flex-wrap:wrap;gap:6px}
.chip{margin:0;padding:7px 11px;border:1px solid var(--aip-line,#dfe3e8);border-radius:16px;background:var(--aip-surface,#fff);color:var(--aip-ink,#1c1f24);font-size:14px;line-height:1.3;font-family:inherit;cursor:pointer;text-align:left}
.chip:hover{border-color:var(--aip-primary,#2E5A8F)}
.btn{margin:0;padding:9px 14px;border:0;border-radius:10px;background:var(--aip-primary,#2E5A8F);color:var(--aip-on-primary,#fff);font-weight:600;font-size:14px;line-height:1.2;font-family:inherit;cursor:pointer}
.btn.ghost{background:transparent;color:var(--aip-ink,#1c1f24);border:1px solid var(--aip-line,#dfe3e8)}
.btn[disabled],.btn[aria-disabled="true"]{opacity:.6;cursor:default}
.actions{display:flex;gap:8px;flex-wrap:wrap;margin-top:4px}
.cta{align-self:flex-start;max-width:86%;text-align:left}
.shell~.panel{animation:none}
.composer{display:flex;align-items:flex-end;gap:8px;padding:10px 12px;border-top:1px solid var(--aip-line,#dfe3e8);background:var(--aip-surface,#fff)}
textarea,input{width:100%;margin:0;padding:9px 11px;border:1px solid var(--aip-line,#dfe3e8);border-radius:10px;background:var(--aip-surface,#fff);color:var(--aip-ink,#1c1f24);font-size:16px;line-height:1.4;font-family:inherit}
.composer textarea{flex:1;resize:none;max-height:120px}
.composer textarea[aria-disabled="true"]{opacity:.7}
.send{flex:none;width:42px;height:42px;border-radius:21px;background:var(--aip-primary,#2E5A8F);color:var(--aip-on-primary,#fff)}
.send:hover{background:var(--aip-primary,#2E5A8F);opacity:.9}
.send[aria-disabled="true"]{opacity:.5;cursor:default}
.lead{display:flex;flex-direction:column;gap:9px;padding:12px;border:1px solid var(--aip-line,#dfe3e8);border-radius:12px}
.lead h3{margin:0;font-weight:600;font-size:15px;line-height:1.3;font-family:inherit}
.lead label{display:flex;flex-direction:column;gap:4px;font-size:13px;color:var(--aip-ink,#1c1f24)}
.lead .hint{margin:0;font-size:12.5px;color:var(--aip-ink-muted,#5b6270)}
.lead .check{flex-direction:row;align-items:flex-start;gap:8px;font-size:12.5px;line-height:1.4}
.lead .check input{width:18px;height:18px;flex:none;margin-top:1px;accent-color:var(--aip-primary,#2E5A8F)}
.lead [aria-invalid="true"]{border-color:#b42318}
.err{margin:0;font-size:13px;color:#b42318}
.err:empty{display:none}
.hp{position:absolute!important;left:-10000px!important;width:1px;height:1px;overflow:hidden}
.foot{margin:0;padding:0 12px 8px;font-size:11.5px;color:var(--aip-ink-muted,#5b6270);text-align:center;background:var(--aip-surface,#fff)}
.sr{position:absolute!important;width:1px;height:1px;padding:0;margin:-1px;overflow:hidden;clip:rect(0 0 0 0);white-space:nowrap;border:0}
.crow{display:flex;justify-content:center;gap:4px;padding:8px;border-bottom:1px solid var(--aip-line,#dfe3e8)}
.cb{position:relative;flex:0 1 88px;min-width:0;display:flex;flex-direction:column;align-items:center;gap:2px;padding:5px 0;border:1px solid var(--aip-line,#dfe3e8);border-radius:12px;color:var(--aip-primary,#2E5A8F);text-decoration:none;font-weight:600;font-size:12px;line-height:1.3}
.cb svg{width:20px;height:20px}
.cbl{max-width:100%;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;color:var(--aip-ink,#1c1f24)}
.cb-whatsapp{color:#1DA851}
.cb-instagram{color:#C13584}
@media (hover:hover){.cb:hover{border-color:var(--aip-primary,#2E5A8F)}}
@media (max-width:359px){.cb{font-size:11px}}
@media (max-height:500px){.crow{padding:4px 8px}.cb{flex-basis:64px;padding:4px 0}.cbl{position:absolute;width:1px;height:1px;overflow:hidden;clip:rect(0 0 0 0)}}
`;

  // src/widgets/assistant/bridge.ts
  var PANEL_EVENT = "aiprofile-assistant-panel";

  // src/widgets/assistant/panel.ts
  var MAX_MESSAGE = 500;
  var MAX_LEAD_QUESTION = 300;
  var FOCUSABLE = 'a[href],button:not([disabled]),textarea:not([disabled]),input:not([disabled]):not([tabindex="-1"])';
  var mountPanel = (o) => {
    const cfg = o.config;
    const t = PANEL_COPY[uiLang(cfg.lang)];
    addStyles(o.root, PANEL_CSS, cfg.nonce);
    const conv = createConversation({
      api: createHttpClient({ api: cfg.api, ticketUrl: cfg.ticketUrl, firstParty: cfg.firstParty }),
      ticket: cfg.ticket,
      lang: cfg.lang,
      pagePath: location.pathname
    });
    let name = cfg.name || t.businessFallback;
    let session = null;
    let starting = false;
    let busy = false;
    let isOpen = false;
    let leadBox = null;
    let cta = null;
    let ctaQuestion = "";
    let leadQ = null;
    let leadTouched = false;
    let composerOn = false;
    let chatEnded = false;
    let lastAsked = "";
    let openedAt = 0;
    let turnsThisOpen = 0;
    const title = h("h2", { id: "aip-title" }, [t.title(name)]);
    const closeBtn = h("button", { type: "button", class: "icon-btn", "aria-label": t.close }, [
      icon(ICON_CLOSE)
    ]);
    const notice = h("p", { class: "notice", id: "aip-notice" });
    const log = h("div", {
      class: "log",
      role: "log",
      "aria-live": "polite",
      "aria-relevant": "additions"
    });
    const chips = h("div", {
      class: "chips",
      role: "group",
      "aria-label": t.suggestionsLabel,
      hidden: true
    });
    const leadSlot = h("div");
    const body = h("div", { class: "body" }, [notice, log, chips, leadSlot]);
    const input = h("textarea", {
      id: "aip-input",
      rows: 1,
      maxlength: MAX_MESSAGE,
      placeholder: t.inputPlaceholder,
      "aria-label": t.inputLabel,
      readonly: true,
      "aria-disabled": "true"
    });
    const sendBtn = h(
      "button",
      { type: "submit", class: "icon-btn send", "aria-label": t.send, "aria-disabled": "true" },
      [icon(ICON_SEND)]
    );
    const composer = h("form", { class: "composer", novalidate: true }, [input, sendBtn]);
    const foot = cfg.credit ? h("p", { class: "foot" }) : null;
    const cc = CONTACT_COPY[uiLang(cfg.lang)];
    const contacts = contactList(cfg.contacts);
    const crow = contacts.length ? h("div", { class: "crow", role: "group", "aria-label": cc.group }, contacts.map((c) => contactLink(cfg, c, cc[c.channel], "cb", "cbl"))) : null;
    const panel = h(
      "div",
      {
        class: "panel",
        role: "dialog",
        "aria-modal": "true",
        "aria-labelledby": "aip-title",
        "aria-describedby": "aip-notice",
        hidden: true
      },
      [h("div", { class: "head" }, [title, closeBtn]), crow, body, composer, foot]
    );
    o.root.appendChild(panel);
    function link(href, text) {
      return h("a", { href, target: "_blank", rel: "noopener noreferrer" }, [text]);
    }
    function drawNotice() {
      notice.textContent = "";
      if (cfg.firstParty) {
        append(notice, [
          t.ownNoticeBefore,
          link(ownPrivacyUrl(cfg.api, uiLang(cfg.lang)), t.ownNoticeLink),
          t.ownNoticeAfter
        ]);
        return;
      }
      append(notice, [t.noticeBefore(name)]);
      if (cfg.privacyUrl)
        append(notice, [link(cfg.privacyUrl, t.noticeBusinessLink(name)), t.noticeAnd]);
      append(notice, [link(aiprofilePrivacyUrl(cfg.api), t.noticeAiprofileLink), t.noticeAfter]);
    }
    function drawNames() {
      title.textContent = t.title(name);
      drawNotice();
      if (foot) foot.textContent = t.credit;
    }
    drawNames();
    function scrollDown() {
      body.scrollTop = body.scrollHeight;
    }
    function reveal(el) {
      const top = body.scrollTop + el.getBoundingClientRect().top - body.getBoundingClientRect().top - 8;
      const target = Math.max(0, Math.min(top, body.scrollHeight - body.clientHeight));
      const still = typeof matchMedia == "function" && matchMedia("(prefers-reduced-motion: reduce)").matches;
      if (typeof body.scrollTo == "function") body.scrollTo({ top: target, behavior: still ? "auto" : "smooth" });
      else body.scrollTop = target;
    }
    function addVisitor(text) {
      log.appendChild(
        h("div", { class: "msg visitor" }, [h("span", { class: "sr" }, [t.you + ": "]), text])
      );
      scrollDown();
    }
    function addAssistant(text, rate) {
      return log.appendChild(h("div", { class: "msg assistant" }, [h("span", { class: "sr" }, [t.assistant + ": "]), text, rate]));
    }
    function thumbs(token, messageId) {
      const row = h("div", { class: "fb", role: "group", "aria-label": t.feedbackLabel });
      const votes = ["up", "down"];
      const buttons = [];
      let current = null;
      let saved = null;
      let busy2 = false;
      function show(v) {
        current = v;
        votes.forEach((k, i) => buttons[i].setAttribute("aria-pressed", k === v ? "true" : "false"));
      }
      async function sync() {
        if (busy2) return;
        busy2 = true;
        while (current !== null && current !== saved) {
          const v = current;
          if (await conv.sendFeedback(token, messageId, v)) saved = v;
          else {
            if (current === v) show(saved);
            break;
          }
        }
        busy2 = false;
      }
      for (const vote of votes) {
        const b = h(
          "button",
          {
            type: "button",
            class: "fb-btn fb-" + vote,
            "aria-label": vote === "up" ? t.feedbackUp : t.feedbackDown,
            "aria-pressed": "false"
          },
          [icon(ICON_THUMB)]
        );
        b.addEventListener("click", () => {
          if (current === vote) return;
          show(vote);
          void sync();
        });
        buttons.push(b);
        row.appendChild(b);
      }
      return row;
    }
    function addSystem(text, action) {
      const box = h("div", { class: "msg system" }, [text]);
      if (action) {
        const b = h("button", { type: "button", class: "btn ghost" }, [action.label]);
        b.addEventListener("click", () => {
          if (box.parentNode) box.parentNode.removeChild(box);
          action.run();
          settleFocus();
        });
        box.appendChild(h("div", { class: "actions" }, [b]));
      }
      log.appendChild(box);
      scrollDown();
      return box;
    }
    let typing = null;
    function setTyping(on, label = t.thinking) {
      if (on && !typing) {
        typing = h("div", { class: "typing" }, [
          h("i"),
          h("i"),
          h("i"),
          h("span", { class: "sr" }, [label])
        ]);
        body.insertBefore(typing, chips);
        scrollDown();
      } else if (!on && typing) {
        if (typing.parentNode) typing.parentNode.removeChild(typing);
        typing = null;
      }
    }
    function setComposer(enabled) {
      composerOn = enabled;
      input.readOnly = !enabled;
      for (const el of [input, sendBtn]) {
        if (enabled) el.removeAttribute("aria-disabled");
        else el.setAttribute("aria-disabled", "true");
      }
    }
    function settleFocus(prefer) {
      if (!isOpen) return;
      if (prefer && prefer.isConnected) {
        prefer.focus();
        return;
      }
      const a = o.root.activeElement;
      if (a && panel.contains(a) && a.getClientRects().length > 0) return;
      (session && !chatEnded ? input : closeBtn).focus();
    }
    function failed(reason, offerLead2) {
      if (reason === "unavailable") {
        o.onUnavailable();
        return;
      }
      if (reason === "rate_limited") {
        addSystem(t.errorTooMany);
        return;
      }
      if (reason === "too_many_conversations") {
        addSystem(t.errorTooManyConversations);
        return;
      }
      if (reason === "limit_reached") {
        chatEnded = true;
        setComposer(false);
        const canLead = conv.canLead();
        const box = addSystem(
          canLead ? t.errorLimit(name) : t.errorClosed(name),
          canLead ? { label: t.passOn, run: () => showLead(lastAsked, true) } : void 0
        );
        settleFocus(box.querySelector("button") || closeBtn);
        return;
      }
      addSystem(
        t.errorGeneric,
        offerLead2 && conv.canLead() ? { label: t.passOn, run: () => showLead(lastAsked, true) } : void 0
      );
    }
    async function start() {
      if (session || starting) return;
      starting = true;
      setTyping(true, t.connecting);
      const res = await conv.start();
      starting = false;
      setTyping(false);
      if (!res.ok) {
        if (res.reason === "unavailable" || res.reason === "limit_reached")
          return failed(res.reason, false);
        addSystem(
          res.reason === "rate_limited" ? t.errorTooMany : res.reason === "too_many_conversations" ? t.errorTooManyConversations : t.errorGeneric,
          { label: t.retry, run: () => void start() }
        );
        return;
      }
      session = res.session;
      if (session.business && session.business.name) name = session.business.name;
      drawNames();
      if (session.theme)
        applyTheme(o.host, cleanTheme(session.theme, cfg.theme));
      if (session.greeting) {
        addAssistant(session.greeting);
        scrollDown();
      }
      drawChips(session.suggestions || []);
      setComposer(true);
      if (isOpen) input.focus();
    }
    function drawChips(list) {
      chips.textContent = "";
      const items = list.filter((s) => typeof s === "string" && s.trim()).slice(0, 3);
      for (const q of items) {
        const b = h("button", { type: "button", class: "chip" }, [q]);
        b.addEventListener("click", () => void ask(q));
        chips.appendChild(b);
      }
      chips.hidden = items.length === 0;
    }
    async function ask(raw) {
      const text = raw.replace(/\s+/g, " ").trim().slice(0, MAX_MESSAGE);
      if (!text || busy || !session || !composerOn) return;
      busy = true;
      chips.hidden = true;
      input.value = "";
      setComposer(false);
      settleFocus();
      lastAsked = text;
      turnsThisOpen++;
      addVisitor(text);
      setTyping(true);
      const res = await conv.send(text);
      const follow = body.scrollHeight - body.scrollTop - body.clientHeight < 48;
      setTyping(false);
      busy = false;
      if (res.ok) {
        const reply = res.reply;
        const token = conv.token();
        const answer = addAssistant(String(reply.text || ""), reply.kind === "answer" && reply.messageId && token ? thumbs(token, reply.messageId) : null);
        setComposer(true);
        if (reply.offerLead === true) offerLead(reply.leadQuestion || text);
        if (follow) reveal(answer);
      } else {
        if (res.reason !== "limit_reached") setComposer(true);
        failed(res.reason, true);
      }
      settleFocus();
    }
    composer.addEventListener("submit", (e) => {
      e.preventDefault();
      void ask(input.value);
    });
    input.addEventListener("keydown", (e) => {
      if (e.key === "Enter" && !e.shiftKey && !e.isComposing) {
        e.preventDefault();
        void ask(input.value);
      }
    });
    function offerLead(question) {
      if (leadBox) return showLead(question, false);
      ctaQuestion = question;
      if (!cta) {
        const b = h("button", { type: "button", class: "btn cta" }, [t.leadCta]);
        b.addEventListener("click", () => {
          dropCta();
          const token = conv.token();
          if (token) sendEvent(cfg.api, cfg.firstParty, { event: "lead_cta_click", session: token });
          showLead(ctaQuestion, true);
        });
        cta = b;
      }
      log.appendChild(cta);
    }
    function dropCta() {
      if (cta && cta.parentNode) cta.parentNode.removeChild(cta);
      cta = null;
    }
    function closeLead() {
      if (leadBox && leadBox.parentNode) leadBox.parentNode.removeChild(leadBox);
      leadBox = null;
      leadQ = null;
      leadTouched = false;
    }
    function field(label, control) {
      return h("label", null, [label, control]);
    }
    function showLead(question, focus) {
      if (leadBox && leadQ) {
        if (!leadTouched) leadQ.value = question;
        if (focus) leadQ.focus();
        return;
      }
      const shownAt = Date.now();
      const id = (s) => "aip-lead-" + s;
      const q = h("textarea", {
        id: id("q"),
        rows: 2,
        maxlength: MAX_LEAD_QUESTION,
        required: true
      });
      q.value = question;
      const nm = h("input", { id: id("name"), type: "text", autocomplete: "name", maxlength: 80 });
      const ph = h("input", {
        id: id("phone"),
        type: "tel",
        autocomplete: "tel",
        inputmode: "tel",
        maxlength: 30
      });
      const em = h("input", {
        id: id("email"),
        type: "email",
        autocomplete: "email",
        maxlength: 254
      });
      const ok = h("input", { id: id("consent"), type: "checkbox", required: true });
      const hp = h("input", { type: "text", name: "website", tabindex: -1, autocomplete: "off" });
      const err = h("p", { class: "err", id: id("err"), role: "alert" });
      const submit = h("button", { type: "submit", class: "btn" }, [t.leadSubmit(name)]);
      const cancel = h("button", { type: "button", class: "btn ghost" }, [t.leadCancel]);
      const consentText = h("span", null, [
        (cfg.firstParty ? t.ownLeadConsent(name) : t.leadConsent(name)) + " "
      ]);
      if (cfg.firstParty) {
        append(consentText, [link(ownPrivacyUrl(cfg.api, uiLang(cfg.lang)), t.ownLeadPrivacy)]);
      } else {
        if (cfg.privacyUrl)
          append(consentText, [link(cfg.privacyUrl, t.leadPrivacy + " " + name), ", "]);
        append(consentText, [link(aiprofilePrivacyUrl(cfg.api), t.leadPrivacy + " AiProfile")]);
      }
      const form = h("form", { class: "lead", novalidate: true, "aria-labelledby": id("title") }, [
        h("h3", { id: id("title") }, [t.leadTitle(name)]),
        field(t.leadQuestion, q),
        field(t.leadName, nm),
        h("p", { class: "hint", id: id("hint") }, [t.leadContactHint]),
        field(t.leadPhone, ph),
        field(t.leadEmail, em),
        session && session.business && session.business.health ? h("p", { class: "hint" }, [t.leadHealth]) : null,
        h("label", { class: "check" }, [ok, consentText]),
        h("div", { class: "hp", "aria-hidden": "true" }, [h("label", null, ["Website", hp])]),
        err,
        h("div", { class: "actions" }, [submit, cancel])
      ]);
      ph.setAttribute("aria-describedby", id("hint"));
      em.setAttribute("aria-describedby", id("hint"));
      const controls = {
        question: q,
        name: nm,
        phone: ph,
        email: em,
        contact: ph,
        consent: ok
      };
      const messages = {
        question: t.errQuestion,
        name: t.errName,
        phone: t.errPhone,
        email: t.errEmail,
        contact: t.errNoContact,
        consent: t.errConsent(name)
      };
      function showError(f, text) {
        for (const k of Object.keys(controls))
          controls[k].removeAttribute("aria-invalid");
        err.textContent = text;
        if (f) {
          controls[f].setAttribute("aria-invalid", "true");
          controls[f].setAttribute("aria-errormessage", id("err"));
          controls[f].focus();
        }
      }
      const fromServer = {
        invalid_phone: "phone",
        invalid_email: "email",
        invalid_name: "name",
        invalid_question: "question",
        no_contact: "contact",
        no_consent: "consent"
      };
      form.addEventListener("input", () => {
        leadTouched = true;
      });
      let sending = false;
      function setSending(on) {
        sending = on;
        if (on) submit.setAttribute("aria-disabled", "true");
        else submit.removeAttribute("aria-disabled");
        submit.textContent = on ? t.leadSending : t.leadSubmit(name);
      }
      form.addEventListener("submit", async (e) => {
        e.preventDefault();
        if (sending) return;
        const v = validateLead({
          question: q.value,
          name: nm.value,
          phone: ph.value,
          email: em.value,
          consent: ok.checked
        });
        if (!v.ok) return showError(v.field, messages[v.field]);
        showError(null, "");
        setSending(true);
        const res = await conv.sendLead(v.value, hp.value, Date.now() - shownAt);
        setSending(false);
        if (res.ok) {
          closeLead();
          addSystem(t.leadThanks(name));
          settleFocus();
          return;
        }
        const f = fromServer[res.reason];
        if (f) return showError(f, messages[f]);
        if (res.reason === "refused") {
          closeLead();
          addSystem(t.leadRefused(name));
          settleFocus();
          return;
        }
        if (res.reason === "unavailable") return o.onUnavailable();
        showError(null, res.reason === "rate_limited" ? t.errorTooMany : t.errorGeneric);
      });
      cancel.addEventListener("click", () => {
        closeLead();
        settleFocus();
      });
      leadBox = form;
      leadQ = q;
      dropCta();
      leadSlot.appendChild(form);
      if (focus) q.focus({ preventScroll: true });
      reveal(form);
    }
    function focusables() {
      const all = panel.querySelectorAll(FOCUSABLE);
      const out = [];
      for (let i = 0; i < all.length; i++) {
        const el = all[i];
        if (el.closest(".hp") || el.closest("[hidden]")) continue;
        if (el.getClientRects().length === 0) continue;
        out.push(el);
      }
      return out;
    }
    panel.addEventListener("keydown", (e) => {
      if (e.key === "Escape") {
        e.preventDefault();
        close();
        return;
      }
      if (e.key !== "Tab") return;
      const list = focusables();
      if (list.length === 0) return;
      const first = list[0];
      const last = list[list.length - 1];
      const active = o.root.activeElement;
      if (e.shiftKey && (active === first || !panel.contains(active))) {
        e.preventDefault();
        last.focus();
      } else if (!e.shiftKey && (active === last || !panel.contains(active))) {
        e.preventDefault();
        first.focus();
      }
    });
    closeBtn.addEventListener("click", () => close());
    function reportClosed(how) {
      if (!openedAt) return;
      const token = conv.token();
      const openS = Math.round((Date.now() - openedAt) / 1e3);
      openedAt = 0;
      if (!token && !cfg.ticket) return;
      sendEvent(cfg.api, cfg.firstParty, __spreadProps(__spreadValues({
        event: "closed"
      }, token ? { session: token } : { ticket: cfg.ticket }), {
        openS,
        turns: turnsThisOpen,
        how
      }));
    }
    addEventListener("pagehide", () => {
      if (isOpen) reportClosed("leave");
    });
    addEventListener("pageshow", (e) => {
      if (isOpen && e.persisted) {
        openedAt = Date.now();
        turnsThisOpen = 0;
      }
    });
    function open() {
      if (isOpen) return;
      isOpen = true;
      openedAt = Date.now();
      turnsThisOpen = 0;
      panel.hidden = false;
      if (session && !chatEnded) input.focus();
      else closeBtn.focus();
      void start();
    }
    function close() {
      if (!isOpen) return;
      isOpen = false;
      panel.hidden = true;
      reportClosed("close");
      o.onClosed();
      o.launcher.focus();
    }
    return { open, close };
  };
  var me = document.currentScript;
  if (me) me.dispatchEvent(new CustomEvent(PANEL_EVENT, { detail: mountPanel }));
})();
